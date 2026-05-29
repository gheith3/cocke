<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Services\GitLockService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Acquire a distributed lock on a git branch before pushing, merging, or any operation that modifies the remote. Prevents race conditions when multiple AI agents work on the same repo. Returns a lock_token on success (hold for the duration of the operation, then call release-git-lock-tool). Returns wait=true if another agent already holds the lock. TTL defaults to 30 minutes (auto-expires to prevent deadlocks).')]
class AcquireGitLockTool extends Tool
{
    use ResolvesProject;

    public function __construct(
        private readonly GitLockService $locks,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug  = (string) $request->get('id_or_slug');
        $branch    = (string) $request->get('branch');
        $role      = (string) $request->get('role');
        $operation = (string) ($request->get('operation') ?: 'push');
        $ttl       = $request->get('ttl') ? (int) $request->get('ttl') : null;

        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        if (! $branch) {
            return Response::error("branch is required.");
        }

        // Check if already locked
        $holder = $this->locks->whoHolds($project->slug, $branch);
        if ($holder) {
            return Response::structured([
                'acquired'     => false,
                'wait'         => true,
                'held_by'      => $holder['role'],
                'operation'    => $holder['operation'],
                'acquired_at'  => $holder['acquired_at'],
                'ttl_seconds'  => $holder['ttl_seconds'],
                'message'      => "Branch {$branch} is locked by {$holder['role']} ({$holder['operation']}). Wait or retry.",
            ]);
        }

        $token = $this->locks->acquire($project->slug, $branch, $role, $operation, $ttl);

        if (! $token) {
            // Race condition: another agent grabbed it between check and acquire
            $holder = $this->locks->whoHolds($project->slug, $branch);
            return Response::structured([
                'acquired'     => false,
                'wait'         => true,
                'held_by'      => $holder['role'] ?? 'unknown',
                'operation'    => $holder['operation'] ?? 'unknown',
                'message'      => "Branch {$branch} was just locked by another agent. Retry shortly.",
            ]);
        }

        return Response::structured([
            'acquired'     => true,
            'lock_token'   => $token,
            'branch'       => $branch,
            'project_slug' => $project->slug,
            'ttl_seconds'  => $ttl ?? 1800,
            'message'      => "Lock acquired on {$branch}. You have exclusive access. Call release-git-lock-tool when done.",
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'branch' => $schema->string()
                ->description('Git branch to lock, e.g. "develop", "main", "feat/FH-001-hero".')
                ->required(),
            'role' => $schema->string()
                ->description('Role acquiring the lock, e.g. DevOps-Engineer, Tech-Lead.')
                ->required(),
            'operation' => $schema->string()
                ->description('What you plan to do: push, merge, rebase, force-push, deploy.')
                ->default('push'),
            'ttl' => $schema->integer()
                ->description('Lock TTL in seconds (60-3600). Default 1800 (30 min).'),
        ];
    }
}
