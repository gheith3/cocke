<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Enums\Priority;
use App\Enums\ProjectUpdateKind;
use App\Enums\ProjectUpdateStatus;
use App\Models\ProjectUpdate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List owner-supplied updates for a project. Filter by status (pending/converting/converted/in_progress/done/deferred/cancelled) and/or kind (design/security/bug/feature/copy/etc). This is the canonical way for the orchestrator to discover new feedback items at the start of every session.')]
class ListPendingUpdatesTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $query = ProjectUpdate::query()
            ->where('project_id', $project->id)
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 WHEN 'low' THEN 4 END")
            ->orderByDesc('created_at');

        $status = $request->get('status');
        if ($status) {
            $query->where('status', (string) $status);
        } else {
            $query->whereIn('status', ProjectUpdateStatus::openValues());
        }

        $kind = $request->get('kind');
        if ($kind) {
            $query->where('kind', (string) $kind);
        }

        $limit = (int) $request->get('limit', 50);
        $limit = max(1, min(200, $limit));
        $updates = $query->limit($limit)->get();

        return Response::structured([
            'project_id' => $project->id,
            'slug'       => $project->slug,
            'count'      => $updates->count(),
            'updates'    => $updates->map(fn (ProjectUpdate $u) => [
                'id'              => $u->id,
                'title'           => $u->title,
                'description'     => $u->description,
                'kind'            => $u->kind?->value ?? $u->kind,
                'priority'        => $u->priority?->value ?? $u->priority,
                'status'          => $u->status?->value ?? $u->status,
                'suggested_role'  => $u->suggested_role,
                'requested_by'    => $u->requested_by,
                'attachments'     => $u->attachments,
                'metadata'        => $u->metadata,
                'created_at'      => optional($u->created_at)->toIso8601String(),
                'converted_at'    => optional($u->converted_at)->toIso8601String(),
                'completed_at'    => optional($u->completed_at)->toIso8601String(),
            ])->all(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
            'status' => $schema->string()->description('Filter by status. If omitted, returns only open statuses (pending/converting/converted/in_progress).')->enum(['pending', 'converting', 'converted', 'in_progress', 'done', 'deferred', 'cancelled']),
            'kind' => $schema->string()->description('Filter by kind.')->enum(['design', 'content', 'security', 'bug', 'feature', 'copy', 'seo', 'performance', 'accessibility', 'infra', 'marketing', 'feedback', 'other']),
            'limit' => $schema->integer()->description('Max results (1-200, default 50).')->default(50),
        ];
    }
}
