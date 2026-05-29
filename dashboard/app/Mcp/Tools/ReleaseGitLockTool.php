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

#[Description('Release a distributed git lock previously acquired via acquire-git-lock-tool. Must provide the exact lock_token returned by acquire. Only the lock owner can release it. Always call this after push/merge/operation completes — even on failure — so other agents are not blocked.')]
class ReleaseGitLockTool extends Tool
{
    use ResolvesProject;

    public function __construct(
        private readonly GitLockService $locks,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug   = (string) $request->get('id_or_slug');
        $branch     = (string) $request->get('branch');
        $token      = (string) $request->get('lock_token');
        $force      = (bool) ($request->get('force') ?? false);

        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        if (! $branch) {
            return Response::error("branch is required.");
        }

        if (! $token && ! $force) {
            return Response::error("lock_token is required (or pass force=true for admin override).");
        }

        if ($force) {
            $this->locks->forceRelease($project->slug, $branch);
            return Response::structured([
                'released'     => true,
                'forced'       => true,
                'branch'       => $branch,
                'project_slug' => $project->slug,
                'message'      => "Lock on {$branch} force-released.",
            ]);
        }

        $ok = $this->locks->release($project->slug, $branch, $token);

        if (! $ok) {
            // Check if lock exists with different token
            $holder = $this->locks->whoHolds($project->slug, $branch);
            if ($holder) {
                return Response::structured([
                    'released'     => false,
                    'error'        => 'token_mismatch',
                    'held_by'      => $holder['role'],
                    'message'      => "Lock on {$branch} is held by {$holder['role']} with a different token. You cannot release it.",
                ]);
            }
            return Response::structured([
                'released'     => true,
                'was_expired'  => true,
                'message'      => "Lock on {$branch} was already expired or did not exist.",
            ]);
        }

        return Response::structured([
            'released'     => true,
            'branch'       => $branch,
            'project_slug' => $project->slug,
            'message'      => "Lock on {$branch} released. Other agents may now acquire it.",
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'branch' => $schema->string()
                ->description('Git branch whose lock to release.')
                ->required(),
            'lock_token' => $schema->string()
                ->description('The token returned by acquire-git-lock-tool. Required unless force=true.'),
            'force' => $schema->boolean()
                ->description('Force-release the lock regardless of token (orchestrator/admin only). Use sparingly — can cause race conditions.')
                ->default(false),
        ];
    }
}
