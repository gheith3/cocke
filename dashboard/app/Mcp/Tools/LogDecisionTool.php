<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Decision;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Log an architectural/business decision on a Fahim project (with rationale, alternatives considered, impact, and tags). Also emits a decision_logged activity event and stores a semantic memory in Qdrant (via the qdrant queue) for future reference.')]
class LogDecisionTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $taskId = $request->get('task_id');
        if ($taskId && ! Str::isUuid((string) $taskId)) {
            return Response::error("task_id must be a UUID: {$taskId}");
        }

        $decision = Decision::create([
            'project_id'      => $project->id,
            'task_id'         => $taskId ?: null,
            'decision'        => (string) $request->get('decision'),
            'rationale'       => (string) $request->get('rationale', ''),
            'alternatives'    => (string) $request->get('alternatives', ''),
            'decided_by_role' => (string) $request->get('decided_by_role'),
            'impact'          => (string) $request->get('impact', 'medium'),
            'tags'            => $request->array('tags') ?? [],
            'status'          => 'active',
            'decided_at'      => now(),
        ]);

        app(AgentActivityBroadcaster::class)
            ->decisionLogged($project, (string) $request->get('decided_by_role'),
                Str::limit((string) $request->get('decision'), 80), (string) $decision->id);

        return Response::structured([
            'decision_id'     => $decision->id,
            'project_id'      => $project->id,
            'decision'        => $decision->decision,
            'decided_by_role' => $decision->decided_by_role,
            'impact'          => $decision->impact?->value,
            'tags'            => $decision->tags,
            'decided_at'      => optional($decision->decided_at)->toIso8601String(),
            'message'         => 'Decision logged + activity event emitted.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
            'decision' => $schema->string()->description('The decision itself (one sentence).')->required(),
            'decided_by_role' => $schema->string()->description('Role making the decision, e.g. Tech-Lead, CTO, Product-Manager.')->required(),
            'rationale' => $schema->string()->description('Why this decision was made.'),
            'alternatives' => $schema->string()->description('What other options were considered and rejected.'),
            'impact' => $schema->string()->description('Impact level.')->enum(['critical', 'high', 'medium', 'low'])->default('medium'),
            'tags' => $schema->array()->description('Tags for retrieval, e.g. ["architecture","frontend","payments"].'),
            'task_id' => $schema->string()->description('Optional task UUID this decision relates to.'),
        ];
    }
}
