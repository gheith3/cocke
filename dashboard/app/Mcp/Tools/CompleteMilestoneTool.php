<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectMilestone;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Mark a Fahim project milestone as completed (or create it first if it does not exist). This stamps completed_at, updates status, and emits a milestone_completed activity event.')]
class CompleteMilestoneTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $name = (string) $request->get('name');
        $milestone = ProjectMilestone::where('project_id', $project->id)
            ->where('name', $name)
            ->first();

        if (! $milestone) {
            $milestone = ProjectMilestone::create([
                'project_id'          => $project->id,
                'name'                => $name,
                'description'         => (string) $request->get('description', ''),
                'summary'             => (string) $request->get('summary', ''),
                'owner_role'          => (string) $request->get('owner_role', ''),
                'task_ids'            => $request->array('task_ids') ?? [],
                'acceptance_criteria' => $request->array('acceptance_criteria') ?? [],
                'target_date'         => $request->get('target_date') ? \Carbon\Carbon::parse((string) $request->get('target_date'))->toDateString() : null,
                'status'              => 'pending',
            ]);
        }

        $milestone->status       = 'completed';
        $milestone->completed_at = now();
        $milestone->summary      = (string) $request->get('summary', $milestone->summary ?: '');
        $milestone->save();

        app(AgentActivityBroadcaster::class)
            ->emit($project, (string) $request->get('owner_role', $milestone->owner_role ?: 'Project-Manager'),
                'task_completed', "Milestone completed: {$milestone->name}", [
                    'milestone_id' => (string) $milestone->id,
                ]);

        return Response::structured([
            'milestone_id' => $milestone->id,
            'name'         => $milestone->name,
            'status'       => $milestone->status?->value ?? $milestone->status,
            'completed_at' => optional($milestone->completed_at)->toIso8601String(),
            'message'      => 'Milestone marked completed.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
            'name' => $schema->string()->description('Milestone name. If it does not exist it will be created.')->required(),
            'summary' => $schema->string()->description('Summary of what was achieved.'),
            'description' => $schema->string()->description('Full description (used only when creating).'),
            'owner_role' => $schema->string()->description('Role responsible, e.g. Product-Manager.'),
            'task_ids' => $schema->array()->description('UUIDs of tasks that make up this milestone.'),
            'acceptance_criteria' => $schema->array()->description('Acceptance criteria checklist.'),
            'target_date' => $schema->string()->description('Target date (ISO 8601).'),
        ];
    }
}
