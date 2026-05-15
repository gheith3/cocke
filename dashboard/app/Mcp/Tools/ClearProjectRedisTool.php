<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Redis;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Clear all Redis keys related to a single Fahim project: the hot-state hash, the per-project activity metric, and any project-scoped locks/caches. Safe to run before re-starting a project from scratch. Only touches keys under fahim:*:<project_id>* — never wipes role status or global metrics.')]
class ClearProjectRedisTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $pid = $project->id;
        $deleted = [];
        $patterns = [
            "fahim:project:{$pid}",
            "fahim:project:{$pid}:*",
            "fahim:active:project:{$pid}",
            "fahim:active:project:{$pid}:*",
            "fahim:metric:activity:project:{$pid}",
            "fahim:lock:project:{$pid}",
            "fahim:lock:project:{$pid}:*",
            "fahim:cache:project:{$pid}",
            "fahim:cache:project:{$pid}:*",
        ];

        foreach ($patterns as $pat) {
            $keys = Redis::keys($pat) ?: [];
            foreach ($keys as $k) {
                Redis::del($k);
                $deleted[] = $k;
            }
        }

        return Response::structured([
            'project_id' => $pid,
            'slug'       => $project->slug,
            'deleted'    => $deleted,
            'count'      => count($deleted),
            'note'       => 'Role status, role queues, and global metrics were NOT touched.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
        ];
    }
}
