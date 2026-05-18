<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Emit an activity event for a Fahim project. This inserts a row into project_activity, updates the Redis hot-state hash, and broadcasts over Reverb so the dashboard live feed updates instantly. Every role MUST call this when picking up or completing tasks, logging decisions, uploading assets, or changing phase.')]
class EmitActivityTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug  = (string) $request->get('id_or_slug');
        $role      = (string) $request->get('role');
        $eventType = (string) $request->get('event_type');
        $message   = (string) $request->get('message');
        $payload   = $request->array('payload') ?? [];

        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $activity = app(AgentActivityBroadcaster::class)->emit(
            $project, $role, $eventType, $message, $payload
        );

        return Response::structured([
            'id'         => $activity->id,
            'project_id' => $activity->project_id,
            'role'       => $activity->role,
            'event_type' => $activity->event_type,
            'message'    => $activity->message,
            'occurred_at' => optional($activity->occurred_at)->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'role' => $schema->string()
                ->description('Role name, e.g. Frontend-Developer, Backend-Developer, UI-UX-Designer, DevOps-Engineer.')
                ->required(),
            'event_type' => $schema->string()
                ->description('One of: task_started, task_completed, task_created, decision_logged, asset_uploaded, status_update, phase_change, deploy, chat, blocker, review_requested, task_cancelled, handoff.')
                ->enum(['task_started', 'task_completed', 'task_created', 'decision_logged', 'asset_uploaded', 'status_update', 'phase_change', 'deploy', 'chat', 'blocker', 'review_requested', 'task_cancelled', 'handoff'])
                ->required(),
            'message' => $schema->string()
                ->description('Human-readable summary of the event.')
                ->required(),
            'payload' => $schema->object()
                ->description('Optional structured data. e.g. {"task_id":"T-101","priority":"high"}.'),
        ];
    }
}
