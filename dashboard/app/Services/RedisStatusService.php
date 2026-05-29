<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class RedisStatusService
{
    /**
     * Get the current status of all Fahim roles.
     *
     * @return array<array{role:string, status:string}>
     */
    public function getRoleStatuses(): array
    {
        $keys = Redis::keys('fahim:role:status:*');

        $out = [];
        foreach ($keys as $key) {
            $role = str_replace('fahim:role:status:', '', $key);
            $status = Redis::get($key) ?: 'unknown';
            $out[] = ['role' => $role, 'status' => $status];
        }

        return $out;
    }

    /**
     * Get current work queues per role.
     *
     * @return array<array{role:string, count:int}>
     */
    public function getQueueCounts(): array
    {
        $keys = Redis::keys('fahim:queue:*');

        $out = [];
        foreach ($keys as $key) {
            $role = str_replace('fahim:queue:', '', $key);
            $count = Redis::llen($key) ?: 0;
            $out[] = ['role' => $role, 'count' => (int) $count];
        }

        return $out;
    }

    /**
     * Get all metric counters.
     *
     * @return array<string, int|string>
     */
    public function getMetrics(): array
    {
        $keys = Redis::keys('fahim:metric:*');

        $out = [];
        foreach ($keys as $key) {
            $name = str_replace('fahim:metric:', '', $key);
            $val = Redis::get($key);
            $out[$name] = is_numeric($val) ? (int) $val : $val;
        }

        return $out;
    }

    /**
     * Get active project state.
     */
    public function getActiveProjects(): array
    {
        $keys = Redis::keys('fahim:active:project:*');

        $out = [];
        foreach ($keys as $key) {
            $projectId = str_replace('fahim:active:project:', '', $key);
            $val = Redis::get($key);
            $out[] = ['project_id' => $projectId, 'state' => $val];
        }

        return $out;
    }

    /**
     * Get all current Redis state as a single dashboard payload.
     */
    public function getDashboardPayload(): array
    {
        return [
            'roles'            => $this->getRoleStatuses(),
            'queues'           => $this->getQueueCounts(),
            'metrics'          => $this->getMetrics(),
            'active_projects'  => $this->getActiveProjects(),
            'timestamp'        => now()->toIso8601String(),
        ];
    }

    /**
     * Set a role status.
     */
    public function setRoleStatus(string $role, string $status): void
    {
        Redis::set("fahim:role:status:{$role}", $status);
    }

    /**
     * Push a task into a role queue.
     */
    public function enqueueTask(string $role, string $taskId): void
    {
        Redis::lpush("fahim:queue:{$role}", $taskId);
    }

    /**
     * Pop the next task for a role.
     */
    public function dequeueTask(string $role): ?string
    {
        return Redis::rpop("fahim:queue:{$role}");
    }

    /**
     * Increment a metric counter.
     */
    public function incrementMetric(string $metric, int $amount = 1): int
    {
        return Redis::incrby("fahim:metric:{$metric}", $amount);
    }
}
