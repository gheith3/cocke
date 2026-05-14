<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List Fahim projects with optional filtering by agent_status. Returns slug, name, client, current_phase, current_role for each. Use this to discover what projects exist and what agents are working on.')]
class ListProjectsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $query = Project::query()->with('client')->orderByDesc('updated_at');

        if ($agentStatus = $request->get('agent_status')) {
            $query->where('agent_status', $agentStatus);
        }
        if ($clientSlug = $request->get('client_slug')) {
            $query->whereHas('client', fn ($q) => $q->where('slug', $clientSlug));
        }

        $limit = (int) ($request->get('limit') ?? 25);
        $projects = $query->limit(max(1, min($limit, 100)))->get();

        $rows = $projects->map(fn (Project $p) => [
            'slug'          => $p->slug,
            'name'          => $p->name,
            'client'        => optional($p->client)->name,
            'agent_status'  => $p->agent_status?->value,
            'current_phase' => $p->current_phase,
            'current_role'  => $p->current_role,
            'priority'      => $p->priority?->value,
            'updated_at'    => optional($p->updated_at)->toIso8601String(),
            'staging_url'   => $p->staging_url,
            'production_url' => $p->production_url,
        ])->all();

        return Response::structured([
            'count' => count($rows),
            'projects' => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'agent_status' => $schema->string()
                ->description('Filter by agent_status. One of: draft, queued, planning, designing, building, testing, deploying, launched, paused.')
                ->enum(['draft', 'queued', 'planning', 'designing', 'building', 'testing', 'deploying', 'launched', 'paused']),
            'client_slug' => $schema->string()
                ->description('Filter to a single client by their slug.'),
            'limit' => $schema->integer()
                ->description('Max number of rows to return (1-100, default 25).')
                ->default(25),
        ];
    }
}
