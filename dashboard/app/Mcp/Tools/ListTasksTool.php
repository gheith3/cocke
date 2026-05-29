<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List tasks for a Fahim project with optional filtering by status, owner_role, and priority. Returns task id, title, status, owner_role, priority, deadline, estimated_hours, actual_hours. Use this to discover what work exists and who owns it.')]
class ListTasksTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $query = $project->tasks()->orderByDesc('created_at');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($owner = $request->get('owner_role')) {
            $query->where('owner_role', $owner);
        }
        if ($priority = $request->get('priority')) {
            $query->where('priority', $priority);
        }

        $limit = (int) ($request->get('limit') ?? 50);
        $tasks = $query->limit(max(1, min($limit, 100)))->get();

        $rows = $tasks->map(fn ($t) => [
            'id'              => $t->id,
            'title'           => $t->title,
            'status'          => $t->status?->value ?? $t->status,
            'owner_role'      => $t->owner_role,
            'priority'        => $t->priority?->value ?? $t->priority,
            'deadline'        => optional($t->deadline)->toIso8601String(),
            'estimated_hours' => $t->estimated_hours,
            'actual_hours'    => $t->actual_hours,
        ])->all();

        return Response::structured([
            'count' => count($rows),
            'tasks' => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'status' => $schema->string()
                ->description('Filter by task status: todo, in_progress, blocked, review, completed, cancelled.')
                ->enum(['todo', 'in_progress', 'blocked', 'review', 'completed', 'cancelled']),
            'owner_role' => $schema->string()
                ->description('Filter by assigned role, e.g. Frontend-Developer.'),
            'priority' => $schema->string()
                ->description('Filter by priority: critical, high, normal, low.')
                ->enum(['critical', 'high', 'normal', 'low']),
            'limit' => $schema->integer()
                ->description('Max rows (1-100, default 50).')
                ->default(50),
        ];
    }
}
