<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectWorktree;
use App\Services\AgentActivityBroadcaster;
use App\Services\ProjectGuard;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create a git worktree for a Fahim project, isolating a subagent\'s working directory so parallel agents (Frontend + Backend + Mobile) never overwrite each other\'s files. The worktree lives at Projects/<slug>/worktrees/<role-slug>/<branch>. It is created from the project repo\'s main clone (Projects/<slug>/repo) via `git worktree add`. If the branch does not exist locally, it is created from the base branch (default develop). Returns the absolute path, branch name, and HEAD SHA. The worktree is tracked in the project_worktrees table for cleanup and auditing.')]
class CreateWorktreeTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $branch = trim((string) $request->get('branch'));
        $baseBranch = trim((string) ($request->get('base_branch') ?? 'develop'));
        $role = (string) $request->get('owner_role');
        $taskId = $request->get('task_id');
        $metadata = $request->get('metadata');

        if ($branch === '') {
            return Response::error('branch is required (e.g. feat/FH-20260515-be-auth).');
        }
        if (! ProjectGuard::isValidRole($role)) {
            return Response::error("Invalid Fahim role: '{$role}'. Allowed: " . implode(', ', ProjectGuard::ROLES));
        }

        $repoPath = base_path("../Projects/{$project->slug}/repo");
        if (! is_dir("{$repoPath}/.git")) {
            return Response::error("Project repo not found at {$repoPath}. Run git bootstrap first.");
        }

        $safeBranch = preg_replace('/[^\w\/\-]+/u', '-', $branch) ?: 'worktree';
        $roleSlug = Str::slug($role);
        $worktreePath = base_path("../Projects/{$project->slug}/worktrees/{$roleSlug}/{$safeBranch}");

        // Ensure base branch exists locally
        $fetch = Process::run("cd \"{$repoPath}\" && git fetch origin");
        if ($fetch->failed()) {
            return Response::error("Failed to fetch origin: " . $fetch->errorOutput());
        }

        // Check if branch exists locally or remotely
        $branchExistsLocal = Process::run("cd \"{$repoPath}\" && git show-ref --verify --quiet refs/heads/{$safeBranch}")->successful();
        $branchExistsRemote = Process::run("cd \"{$repoPath}\" && git ls-remote --heads origin {$safeBranch} | grep -q {$safeBranch}")->successful();

        if ($branchExistsLocal || $branchExistsRemote) {
            // Branch exists — just add worktree from it
            $cmd = "cd \"{$repoPath}\" && git worktree add \"{$worktreePath}\" {$safeBranch}";
        } else {
            // Branch does not exist — create from base branch
            $cmd = "cd \"{$repoPath}\" && git worktree add -b {$safeBranch} \"{$worktreePath}\" origin/{$baseBranch}";
        }

        $result = Process::run($cmd);
        if ($result->failed()) {
            $err = $result->errorOutput();
            if (str_contains($err, 'already checked out')) {
                return Response::error("Worktree already exists for branch {$safeBranch}. Use list-worktrees-tool to find it, or remove-worktree-tool to replace it.");
            }
            return Response::error("git worktree add failed: {$err}");
        }

        // Get HEAD SHA
        $shaResult = Process::run("cd \"{$worktreePath}\" && git rev-parse HEAD");
        $headSha = $shaResult->successful() ? trim($shaResult->output()) : null;

        // Check dirty state
        $dirtyResult = Process::run("cd \"{$worktreePath}\" && git status --porcelain");
        $isDirty = $dirtyResult->successful() && trim($dirtyResult->output()) !== '';

        $wt = ProjectWorktree::create([
            'project_id'    => $project->id,
            'task_id'       => $taskId ? (string) $taskId : null,
            'owner_role'    => $role,
            'branch_name'   => $safeBranch,
            'base_branch'   => $baseBranch,
            'absolute_path' => $worktreePath,
            'head_sha'      => $headSha,
            'is_dirty'      => $isDirty,
            'is_active'     => true,
            'metadata'      => is_array($metadata) ? $metadata : null,
        ]);

        app(AgentActivityBroadcaster::class)
            ->chat($project, $role, "Created worktree for {$safeBranch} at {$worktreePath} (HEAD {$headSha})");

        return Response::structured([
            'worktree_id'    => $wt->id,
            'project_id'     => $project->id,
            'slug'           => $project->slug,
            'branch'         => $safeBranch,
            'base_branch'    => $baseBranch,
            'absolute_path'  => $worktreePath,
            'head_sha'       => $headSha,
            'is_dirty'       => $isDirty,
            'owner_role'     => $role,
            'task_id'        => $wt->task_id,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug'   => $schema->string()->description('Project slug or UUID.')->required(),
            'branch'       => $schema->string()->description('Branch name for the worktree (e.g. feat/FH-20260515-be-auth). Sanitized.')->required(),
            'owner_role'   => $schema->string()->description('Fahim role owning this worktree (e.g. Backend-Developer).')->required(),
            'base_branch'  => $schema->string()->description('Base branch to create from if the branch does not exist yet (default: develop).'),
            'task_id'      => $schema->string()->description('Optional task UUID to link this worktree to.'),
            'metadata'     => $schema->object()->description('Optional JSON metadata (e.g. {\"purpose\":\"e2e tests\"}).'),
        ];
    }
}
