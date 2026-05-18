<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

/**
 * Distributed git lock manager for multi-agent coordination.
 *
 * Prevents race conditions when multiple AI agents push/merge to the same
 * branch. Uses Redis SET NX EX for atomic lock acquisition with TTL.
 *
 * Lock key: fahim:git:lock:{project_slug}:{branch}
 * Lock value: JSON { token, role, acquired_at, operation }
 */
class GitLockService
{
    private const PREFIX = 'fahim:git:lock';
    private const DEFAULT_TTL = 1800; // 30 minutes
    private const MAX_TTL = 3600;     // 1 hour

    /**
     * Acquire a lock on a branch. Returns lock token on success, null if busy.
     */
    public function acquire(
        string $projectSlug,
        string $branch,
        string $role,
        string $operation = 'push',
        ?int $ttl = null
    ): ?string {
        $key   = $this->key($projectSlug, $branch);
        $token = (string) Str::uuid();
        $ttl   = max(60, min($ttl ?? self::DEFAULT_TTL, self::MAX_TTL));

        $payload = json_encode([
            'token'       => $token,
            'role'        => $role,
            'operation'   => $operation,
            'acquired_at' => now()->toIso8601String(),
            'expires_at'  => now()->addSeconds($ttl)->toIso8601String(),
        ]);

        // Redis SET key value NX EX ttl — atomic acquire
        $ok = Redis::set($key, $payload, 'NX', 'EX', $ttl);

        return $ok ? $token : null;
    }

    /**
     * Release a lock. Must provide the correct token (owner-only release).
     */
    public function release(string $projectSlug, string $branch, string $token): bool
    {
        $key = $this->key($projectSlug, $branch);

        // Lua script: delete only if token matches (atomic compare-and-delete)
        $script = <<<'LUA'
            local key   = KEYS[1]
            local token = ARGV[1]
            local val   = redis.call('GET', key)
            if not val then return 0 end
            local data  = cjson.decode(val)
            if data.token == token then
                redis.call('DEL', key)
                return 1
            end
            return 0
LUA;

        $result = Redis::eval($script, 1, $key, $token);
        return (bool) $result;
    }

    /**
     * Force-release a lock (orchestrator / admin only). No token check.
     */
    public function forceRelease(string $projectSlug, string $branch): bool
    {
        $key = $this->key($projectSlug, $branch);
        return (bool) Redis::del($key);
    }

    /**
     * Check who holds the lock, if anyone.
     */
    public function whoHolds(string $projectSlug, string $branch): ?array
    {
        $key = $this->key($projectSlug, $branch);
        $val = Redis::get($key);

        if (! $val) {
            return null;
        }

        $data = json_decode($val, true);
        $data['ttl_seconds'] = Redis::ttl($key);
        return $data;
    }

    /**
     * Is the branch currently locked?
     */
    public function isLocked(string $projectSlug, string $branch): bool
    {
        return Redis::exists($this->key($projectSlug, $branch)) > 0;
    }

    /**
     * List all active locks for a project.
     */
    public function listLocks(string $projectSlug): array
    {
        $pattern = self::PREFIX . ":{$projectSlug}:*";
        $keys    = Redis::keys($pattern) ?: [];
        $locks   = [];

        foreach ($keys as $key) {
            $val = Redis::get($key);
            if (! $val) continue;

            $parts  = explode(':', $key);
            $branch = end($parts);
            $data   = json_decode($val, true);
            if (! is_array($data)) continue;
            $data['branch'] = $branch;
            $data['ttl_seconds'] = Redis::ttl($key);
            $locks[] = $data;
        }

        return $locks;
    }

    /**
     * Extend a lock's TTL (owner-only, atomic).
     */
    public function extend(string $projectSlug, string $branch, string $token, int $additionalSeconds): bool
    {
        $key = $this->key($projectSlug, $branch);

        $script = <<<'LUA'
            local key   = KEYS[1]
            local token = ARGV[1]
            local add   = tonumber(ARGV[2])
            local val   = redis.call('GET', key)
            if not val then return 0 end
            local data  = cjson.decode(val)
            if data.token == token then
                local ttl = redis.call('TTL', key)
                if ttl < 0 then ttl = 0 end
                redis.call('EXPIRE', key, ttl + add)
                return 1
            end
            return 0
LUA;

        $result = Redis::eval($script, 1, $key, $token, $additionalSeconds);
        return (bool) $result;
    }

    private function key(string $projectSlug, string $branch): string
    {
        return self::PREFIX . ":{$projectSlug}:{$branch}";
    }
}
