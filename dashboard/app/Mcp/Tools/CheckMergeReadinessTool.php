<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Review;
use App\Models\Task;
use App\Services\GitLockService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Pre-flight check before merging a feature branch into develop (or develop into main). Verifies: (1) the project repo exists locally, (2) the source branch exists, (3) no uncommitted changes, (4) base branch is fetched and up-to-date, (5) no merge conflicts would occur, (6) no critical files would be deleted, (7) required reviews exist (when task_id given), (8) target branch is not currently locked by another agent. Returns ready=true/false plus a list of blockers. Always call this BEFORE acquire-git-lock-tool to avoid holding a lock on an un-mergeable branch.')]
class CheckMergeReadinessTool extends Tool
{
    use ResolvesProject;

    public function __construct(
        private readonly GitLockService $locks,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug   = (string) $request->get('id_or_slug');
        $source     = (string) $request->get('source_branch');
        $target     = (string) ($request->get('target_branch') ?: 'develop');
        $taskId     = $request->get('task_id');
        $requireReviews = $request->array('require_reviews') ?? [];

        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $blockers = [];
        $warnings = [];
        $checks   = [];

        // 1. Repo exists locally
        $repoPath = base_path("../Projects/{$project->slug}");
        if (! File::isDirectory("{$repoPath}/.git")) {
            $blockers[] = "Repo not initialized at {$repoPath}/.git. DevOps-Engineer must run git init first.";
            return $this->response($project->slug, $source, $target, false, $blockers, $warnings, $checks);
        }
        $checks['repo_exists'] = true;

        // 2. Fetch latest from remote (best-effort)
        $fetch = Process::path($repoPath)->run('git fetch origin --prune 2>&1');
        $checks['fetch_remote'] = $fetch->successful();
        if (! $fetch->successful()) {
            $warnings[] = "git fetch failed: " . trim($fetch->output());
        }

        // 3. Source branch exists (local or remote)
        $sourceLocal  = Process::path($repoPath)->run("git rev-parse --verify {$source} 2>&1");
        $sourceRemote = Process::path($repoPath)->run("git rev-parse --verify origin/{$source} 2>&1");
        $sourceExists = $sourceLocal->successful() || $sourceRemote->successful();
        $checks['source_branch_exists'] = $sourceExists;
        if (! $sourceExists) {
            $blockers[] = "Source branch '{$source}' does not exist locally or on origin.";
            return $this->response($project->slug, $source, $target, false, $blockers, $warnings, $checks);
        }

        // 4. Target branch exists
        $targetLocal  = Process::path($repoPath)->run("git rev-parse --verify {$target} 2>&1");
        $targetRemote = Process::path($repoPath)->run("git rev-parse --verify origin/{$target} 2>&1");
        $targetExists = $targetLocal->successful() || $targetRemote->successful();
        $checks['target_branch_exists'] = $targetExists;
        if (! $targetExists) {
            $blockers[] = "Target branch '{$target}' does not exist locally or on origin.";
            return $this->response($project->slug, $source, $target, false, $blockers, $warnings, $checks);
        }

        // 5. No uncommitted changes in working tree
        $status = Process::path($repoPath)->run('git status --porcelain 2>&1');
        $isDirty = $status->successful() && trim($status->output()) !== '';
        $checks['working_tree_clean'] = ! $isDirty;
        if ($isDirty) {
            $warnings[] = "Working tree has uncommitted changes:\n" . trim($status->output());
        }

        // 6. Resolve refs to use for merge analysis
        $sourceRef = $sourceLocal->successful() ? $source : "origin/{$source}";
        $targetRef = $targetLocal->successful() ? $target : "origin/{$target}";

        // 7. Conflict detection via merge-tree
        $mergeTree = Process::path($repoPath)
            ->run("git merge-tree --write-tree --no-messages {$targetRef} {$sourceRef} 2>&1");

        $hasConflicts = false;
        $conflictedFiles = [];
        if ($mergeTree->successful()) {
            // git merge-tree exits 0 on no-conflict, 1 on conflict (newer git).
            // Parse output for <<<<<<< markers as fallback.
            $output = $mergeTree->output();
            if (str_contains($output, '<<<<<<<')) {
                $hasConflicts = true;
                preg_match_all('/^conflict\s+(\S+)/im', $output, $matches);
                $conflictedFiles = array_unique($matches[1] ?? []);
            }
        } else {
            $rc = $mergeTree->exitCode();
            if ($rc === 1) {
                $hasConflicts = true;
                $output = $mergeTree->output();
                preg_match_all('/^conflict\s+(\S+)/im', $output, $matches);
                $conflictedFiles = array_unique($matches[1] ?? []);
            } else {
                $warnings[] = "git merge-tree returned exit {$rc}: " . trim($mergeTree->output());
            }
        }
        $checks['no_merge_conflicts'] = ! $hasConflicts;
        if ($hasConflicts) {
            $blockers[] = "Merging {$source} → {$target} would produce conflicts" .
                (! empty($conflictedFiles) ? " in: " . implode(', ', array_slice($conflictedFiles, 0, 10)) : '.');
        }

        // 8. Check for deleted critical files (any file present in target but missing in source)
        $diff = Process::path($repoPath)
            ->run("git diff --name-status {$targetRef}...{$sourceRef} 2>&1");

        $deletedFiles = [];
        $criticalDeletes = [];
        $criticalPatterns = [
            '/^docker-compose(\.[a-z]+)?\.ya?ml$/',
            '/^Dockerfile/',
            '/^composer\.json$/',
            '/^package\.json$/',
            '/^pubspec\.yaml$/',
            '/^\.github\/workflows\//',
            '/^docs\/use-instructions\.md$/',
            '/^README\.md$/',
            '/^\.env\.example$/',
        ];

        if ($diff->successful()) {
            foreach (explode("\n", trim($diff->output())) as $line) {
                if (! preg_match('/^D\s+(.+)$/', $line, $m)) continue;
                $path = $m[1];
                $deletedFiles[] = $path;
                foreach ($criticalPatterns as $pat) {
                    if (preg_match($pat, $path)) {
                        $criticalDeletes[] = $path;
                        break;
                    }
                }
            }
        }
        $checks['no_critical_deletes'] = empty($criticalDeletes);
        if (! empty($criticalDeletes)) {
            $blockers[] = "Merge would delete critical files: " . implode(', ', $criticalDeletes);
        }
        if (count($deletedFiles) > count($criticalDeletes) && ! empty($deletedFiles)) {
            $warnings[] = count($deletedFiles) . " file(s) would be deleted by this merge: " .
                implode(', ', array_slice($deletedFiles, 0, 10)) .
                (count($deletedFiles) > 10 ? '…' : '');
        }

        // 9. Target branch lock status
        $holder = $this->locks->whoHolds($project->slug, $target);
        $checks['target_unlocked'] = $holder === null;
        if ($holder) {
            $blockers[] = "Target branch '{$target}' is locked by {$holder['role']} ({$holder['operation']}). Wait or coordinate.";
        }

        // 10. Required reviews on associated task
        $checks['required_reviews_present'] = true;
        $reviewSummary = [];
        if ($taskId && ! empty($requireReviews)) {
            $task = Task::find($taskId);
            if (! $task) {
                $blockers[] = "task_id {$taskId} not found — cannot verify reviews.";
                $checks['required_reviews_present'] = false;
            } else {
                $reviews = Review::where('task_id', $task->id)->get();
                foreach ($requireReviews as $needed) {
                    $needed = (string) $needed;
                    $found = $reviews->first(fn ($r) =>
                        $r->reviewer_role === $needed && $r->verdict?->value === 'approved'
                    );
                    $reviewSummary[$needed] = $found ? 'approved' : 'missing';
                    if (! $found) {
                        $blockers[] = "Missing approved review from {$needed} on task {$taskId}.";
                        $checks['required_reviews_present'] = false;
                    }
                }
            }
        }

        $ready = empty($blockers);

        return Response::structured([
            'ready'             => $ready,
            'project_slug'      => $project->slug,
            'source_branch'     => $source,
            'target_branch'     => $target,
            'blockers'          => $blockers,
            'warnings'          => $warnings,
            'checks'            => $checks,
            'review_summary'    => $reviewSummary,
            'deleted_files'     => $deletedFiles,
            'conflicted_files'  => $conflictedFiles,
            'message'           => $ready
                ? "Branch {$source} is ready to merge into {$target}. Acquire lock next."
                : "Branch {$source} is NOT ready to merge into {$target}. Resolve " . count($blockers) . ' blocker(s) first.',
        ]);
    }

    private function response(string $slug, string $source, string $target, bool $ready, array $blockers, array $warnings, array $checks): Response|ResponseFactory
    {
        return Response::structured([
            'ready'         => $ready,
            'project_slug'  => $slug,
            'source_branch' => $source,
            'target_branch' => $target,
            'blockers'      => $blockers,
            'warnings'      => $warnings,
            'checks'        => $checks,
            'message'       => $ready
                ? "Ready to merge."
                : "NOT ready: " . count($blockers) . ' blocker(s).',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'source_branch' => $schema->string()
                ->description('Feature branch to merge, e.g. "feat/FH-001-hero".')
                ->required(),
            'target_branch' => $schema->string()
                ->description('Branch to merge into. Default: develop.')
                ->default('develop'),
            'task_id' => $schema->string()
                ->description('Optional task UUID. If given with require_reviews, verifies approved reviews exist for the task.'),
            'require_reviews' => $schema->array()
                ->description('Optional list of reviewer roles whose approval is required, e.g. ["Tech-Lead","QA-Engineer"]. Default: empty (no review check).'),
        ];
    }
}
