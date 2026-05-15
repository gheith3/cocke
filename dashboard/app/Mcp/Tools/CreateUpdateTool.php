<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectUpdateKind;
use App\Enums\ProjectUpdateStatus;
use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectUpdate;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create a new project update (owner feedback / change request). Typically called by the dashboard, but agents can also use it to record feedback received via other channels. Auto-suggests the right role based on kind. Emits an `update_added` activity event.')]
class CreateUpdateTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request, AgentActivityBroadcaster $broadcaster): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $kind = (string) $request->get('kind', 'feedback');
        $kindEnum = ProjectUpdateKind::tryFrom($kind) ?: ProjectUpdateKind::Feedback;

        $update = ProjectUpdate::create([
            'project_id'     => $project->id,
            'title'          => (string) $request->get('title'),
            'description'    => (string) $request->get('description', ''),
            'kind'           => $kindEnum->value,
            'priority'       => (string) $request->get('priority', 'normal'),
            'status'         => ProjectUpdateStatus::Pending->value,
            'suggested_role' => $request->get('suggested_role') ? (string) $request->get('suggested_role') : $kindEnum->suggestedRole(),
            'requested_by'   => (string) $request->get('requested_by', 'owner'),
            'attachments'    => $request->get('attachments') ?: null,
            'metadata'       => $request->get('metadata') ?: null,
        ]);

        try {
            $broadcaster->emit(
                $project,
                'Project-Manager',
                'update_added',
                "Owner update added [{$kindEnum->value}]: {$update->title}",
                ['update_id' => $update->id, 'kind' => $kindEnum->value, 'priority' => $update->priority?->value]
            );
        } catch (\Throwable $e) {
        }

        return Response::structured([
            'update_id'      => $update->id,
            'project_id'     => $project->id,
            'title'          => $update->title,
            'kind'           => $update->kind?->value,
            'priority'       => $update->priority?->value,
            'status'         => $update->status?->value,
            'suggested_role' => $update->suggested_role,
            'message'        => "Update created. Orchestrator will route to @{$update->suggested_role} (via @Project-Manager) on next session.",
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
            'title' => $schema->string()->description('Short headline of the update / feedback. e.g. "Change hero CTA to green" or "Add 2FA to checkout".')->required(),
            'description' => $schema->string()->description('Detailed description / acceptance criteria. Be specific so PM can split into tasks.')->required(),
            'kind' => $schema->string()->description('Update kind. Drives default routing and dashboard categorisation.')->enum(['design', 'content', 'security', 'bug', 'feature', 'copy', 'seo', 'performance', 'accessibility', 'infra', 'marketing', 'feedback', 'other'])->default('feedback'),
            'priority' => $schema->string()->description('Priority.')->enum(['critical', 'high', 'normal', 'low'])->default('normal'),
            'suggested_role' => $schema->string()->description('Optional override for the suggested owner role. Default comes from kind.'),
            'requested_by' => $schema->string()->description('Who requested it. Default: "owner".')->default('owner'),
            'attachments' => $schema->array()->description('Optional list of attachment URLs / MinIO keys / screenshot refs.'),
            'metadata' => $schema->object()->description('Optional structured metadata (e.g. {"page":"/about","element":"hero"}).'),
        ];
    }
}
