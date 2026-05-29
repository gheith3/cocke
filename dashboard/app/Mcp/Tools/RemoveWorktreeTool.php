<?php

namespace App\Mcp\Tools;

use App\Models\ProjectWorktree;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Process;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Remove a git worktree for a Fahim project by its worktree_id or branch name. Runs `git worktree remove` against the main project repo (Projects/<slug>/repo), prunes refs, and marks the project_worktrees row as inactive. Refuses to remove if the worktree has uncommitted changes unless force=true. Pass delete_branch=true to also delete the local branch after removing the worktree (the remote branch is never touched). Returns the removed worktree metadata.')]
class RemoveWorktreeTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $worktreeId = $request->get('worktree_id');
        $idOrSlug = $request->get('id_or_slug');
        $branch = $request->get('branch');
        $force = (bool) $request->get('force', false);
        $deleteBranch = (bool) $request->get('delete_branch', false);

        $wt = null;
        if ($worktreeId) {
            $wt = ProjectWorktree::find($worktreeId);
        } elseif ($idOrSlug && $branch) {
            $projectQuery = \App\Models\Project::query();
            if (\Illuminate\Support\Str::isUuid($idOrSlug)) {
                $projectQuery->where('id', $idOrSlug);
            } else {
                $projectQuery->where('slug', $idOrSlug);
            }
            $project = $projectQuery->first();
            if ($project) {
                $wt = ProjectWorktree::where('project_id', $project->id)
                    ->where('branch_name', $branch)
                    ->where('is_active', true)
                    ->first();
            }
        } else {
            return Response::error('Provide either worktree_id, or both id_or_slug + branch.');
        }

        if (! $wt) {
            return Response::error('Worktree not found.');
        }

        $project = $wt->project;
        $repoPath = base_path("../Projects/{$project->slug}/repo");
        if (! is_dir("{$repoPath}/.git")) {
            return Response::error("Project repo not found at {$repoPath}.");
        }

        // Check dirty state if not forcing
        $dirtyResult = Process::run("cd \"{$wt->absolute_path}\" && git status --porcelain");
        $isDirty = $dirtyResult->successful() && trim($dirtyResult->output()) !== '';

        if ($isDirty && ! $force) {
            return Response::error("Worktree at {$wt->absolute_path} has uncommitted changes. Commit/stash first, or pass force=true to discard.");
        }

        // Remove worktree
        $forceFlag = $force ? '--force' : '';
        $cmd = "cd \"{$repoPath}\" && git worktree remove {$forceFlag} \"{$wt->absolute_path}\"";
        $result = Process::run($cmd);

        if ($result->failed()) {
            // If git says it's missing on disk, prune and continue
            if (str_contains($result->errorOutput(), 'not a working tree') || ! is_dir($wt->absolute_path)) {
                Process::run("cd \"{$repoPath}\" && git worktree prune");
            } else {
                return Response::error("git worktree remove failed: " . $result->errorOutput());
            }
        }

        // Always prune to clean up refs
        Process::run("cd \"{$repoPath}\" && git worktree prune");

        // Optionally delete the local branch
        $branchDeleted = false;
        if ($deleteBranch) {
            $delFlag = $force ? '-D' : '-d';
            $delResult = Process::run("cd \"{$repoPath}\" && git branch {$delFlag} {$wt->branch_name}");
            $branchDeleted = $delResult->successful();
        }

        $wt->is_active = false;
        $wt->save();

        app(AgentActivityBroadcaster::class)
            ->chat($project, $wt->owner_role, "Removed worktree for {$wt->branch_name} (was at {$wt->absolute_path})");

        return Response::structured([
            'removed'        => true,
            'worktree_id'    => $wt->id,
            'project_id'     => $project->id,
            'slug'           => $project->slug,
            'branch'         => $wt->branch_name,
            'absolute_path'  => $wt->absolute_path,
            'was_dirty'      => $isDirty,
            'force_used'     => $force,
            'branch_deleted' => $branchDeleted,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'worktree_id'   => $schema->string()->description('UUID of the project_worktrees row.'),
            'id_or_slug'    => $schema->string()->description('Project slug or UUID (used with branch).'),
            'branch'        => $schema->string()->description('Branch name (used with id_or_slug).'),
            'force'         => $schema->boolean()->description('Force removal even with uncommitted changes (default false).'),
            'delete_branch' => $schema->boolean()->description('Also delete the local branch after removing the worktree (remote untouched). Default false.'),
        ];
    }
}
