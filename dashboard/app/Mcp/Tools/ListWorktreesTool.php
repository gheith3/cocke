<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectWorktree;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Process;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('List active git worktrees for a Fahim project from the project_worktrees table. Optionally filter by owner_role or task_id. Returns each worktree with branch name, absolute path, HEAD SHA, dirty state (refreshed from disk), and owning role. Use this BEFORE creating a new worktree to avoid collisions. Pass include_inactive=true to also return removed worktrees.')]
class ListWorktreesTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $role = $request->get('owner_role');
        $taskId = $request->get('task_id');
        $includeInactive = (bool) $request->get('include_inactive', false);
        $refresh = (bool) $request->get('refresh', true);

        $query = $project->worktrees()->getQuery();
        if (! $includeInactive) {
            $query->where('is_active', true);
        }
        if ($role) {
            $query->where('owner_role', (string) $role);
        }
        if ($taskId) {
            $query->where('task_id', (string) $taskId);
        }

        $worktrees = $query->orderByDesc('created_at')->get();

        $rows = $worktrees->map(function (ProjectWorktree $wt) use ($refresh) {
            $headSha = $wt->head_sha;
            $isDirty = $wt->is_dirty;
            $existsOnDisk = is_dir("{$wt->absolute_path}/.git") || file_exists("{$wt->absolute_path}/.git");

            if ($refresh && $existsOnDisk) {
                $shaResult = Process::run("cd \"{$wt->absolute_path}\" && git rev-parse HEAD");
                if ($shaResult->successful()) {
                    $headSha = trim($shaResult->output());
                }
                $dirtyResult = Process::run("cd \"{$wt->absolute_path}\" && git status --porcelain");
                if ($dirtyResult->successful()) {
                    $isDirty = trim($dirtyResult->output()) !== '';
                }
                if ($headSha !== $wt->head_sha || $isDirty !== $wt->is_dirty) {
                    $wt->head_sha = $headSha;
                    $wt->is_dirty = $isDirty;
                    $wt->save();
                }
            }

            return [
                'worktree_id'    => $wt->id,
                'branch'         => $wt->branch_name,
                'base_branch'    => $wt->base_branch,
                'absolute_path'  => $wt->absolute_path,
                'head_sha'       => $headSha,
                'is_dirty'       => (bool) $isDirty,
                'is_active'      => (bool) $wt->is_active,
                'exists_on_disk' => $existsOnDisk,
                'owner_role'     => $wt->owner_role,
                'task_id'        => $wt->task_id,
                'metadata'       => $wt->metadata,
                'created_at'     => optional($wt->created_at)->toIso8601String(),
            ];
        })->values()->all();

        return Response::structured([
            'project_id' => $project->id,
            'slug'       => $project->slug,
            'filters'    => array_filter([
                'owner_role'       => $role,
                'task_id'          => $taskId,
                'include_inactive' => $includeInactive ?: null,
            ]),
            'count'      => count($rows),
            'worktrees'  => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug'       => $schema->string()->description('Project slug or UUID.')->required(),
            'owner_role'       => $schema->string()->description('Optional filter by Fahim role.'),
            'task_id'          => $schema->string()->description('Optional filter by linked task UUID.'),
            'include_inactive' => $schema->boolean()->description('Include removed worktrees (default false).'),
            'refresh'          => $schema->boolean()->description('Re-read HEAD SHA + dirty state from disk (default true).'),
        ];
    }
}
