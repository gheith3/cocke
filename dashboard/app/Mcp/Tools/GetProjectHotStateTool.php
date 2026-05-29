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

#[Description('Read the live hot-state hash for a Fahim project from Redis (fahim:project:<id>:current). Returns role, phase, last_event, message, and timestamp. This is the fastest way to know what is happening RIGHT NOW on a project.')]
class GetProjectHotStateTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $hash = Redis::hgetall("fahim:project:{$project->id}:current") ?: [];

        return Response::structured([
            'project_id'   => $project->id,
            'slug'         => $project->slug,
            'hot_state'    => $hash ?: null,
            'last_updated' => $hash['ts'] ?? null,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
        ];
    }
}
