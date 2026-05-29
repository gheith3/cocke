<?php

namespace App\Mcp\Tools;

use App\Enums\AgentStatus;
use App\Mcp\Concerns\ResolvesProject;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Advance a Fahim project to a new phase (and optionally a new active role / agent_status). Updates current_phase, current_role, agent_status on the projects row, stamps started_at on first move out of draft, and emits a phase_change activity event. Call this when handing off between major phases like Design → Build → Test → Deploy.')]
class SetProjectPhaseTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $phase    = (string) $request->get('phase');
        $role     = $request->get('role');
        $status   = $request->get('agent_status');

        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $agentStatus = null;
        if ($status) {
            $agentStatus = AgentStatus::tryFrom((string) $status);
            if (! $agentStatus) {
                return Response::error("Invalid agent_status: {$status}");
            }
        }

        $activity = app(AgentActivityBroadcaster::class)
            ->setPhase($project, $phase, $role ? (string) $role : null, $agentStatus);

        $project->refresh();

        return Response::structured([
            'project_slug'  => $project->slug,
            'current_phase' => $project->current_phase,
            'current_role'  => $project->current_role,
            'agent_status'  => $project->agent_status?->value,
            'activity_id'   => $activity->id,
            'message'       => $activity->message,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'phase' => $schema->string()
                ->description('Short phase label, e.g. "Backend API", "Design", "QA Sign-off".')
                ->required(),
            'role' => $schema->string()
                ->description('Role taking ownership of this phase, e.g. Backend-Developer.'),
            'agent_status' => $schema->string()
                ->description('Optional new agent_status. One of: queued, planning, designing, building, testing, deploying, launched, paused.')
                ->enum(['queued', 'planning', 'designing', 'building', 'testing', 'deploying', 'launched', 'paused']),
        ];
    }
}
