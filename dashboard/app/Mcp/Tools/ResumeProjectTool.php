<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Decision;
use App\Models\Handoff;
use App\Models\ProjectActivity;
use App\Models\ProjectMilestone;
use App\Models\ProjectUpdate;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Redis;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Reconstruct full project state after a session crash or stop. Returns the current phase/role/agent_status, pending owner updates (highest priority — owner feedback), all open tasks (in_progress, blocked, pending) with their owner_role, the last 20 activity events, recent decisions, pending handoffs, milestone progress, the Redis hot-state hash, and a ready-to-act "resume_plan" (P0 owner updates → P1 unblock tasks → P2 handoffs → P3 in-progress → P4 pending). This is the canonical entry point for "Resume project: <slug>".')]
class ResumeProjectTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $activityLimit = (int) $request->get('activity_limit', 20);
        $activityLimit = max(1, min(100, $activityLimit));

        // 1. Open tasks (anything not completed / cancelled)
        $openTasks = Task::query()
            ->where('project_id', $project->id)
            ->whereIn('status', ['pending', 'in_progress', 'blocked'])
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'blocked' THEN 2 WHEN 'pending' THEN 3 END")
            ->orderByDesc('priority')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Task $t) => [
                'id'             => $t->id,
                'title'          => $t->title,
                'status'         => $t->status?->value ?? $t->status,
                'owner_role'     => $t->owner_role,
                'priority'       => $t->priority?->value ?? $t->priority,
                'type'           => $t->type?->value ?? $t->type,
                'estimated_hours' => $t->estimated_hours,
                'actual_hours'   => $t->actual_hours,
                'blockers'       => $t->blockers,
                'branch'         => $t->branch,
                'pr_url'         => $t->pr_url,
                'created_at'     => optional($t->created_at)->toIso8601String(),
                'updated_at'     => optional($t->updated_at)->toIso8601String(),
            ])->all();

        // 2. Task summary by status
        $taskCounts = Task::query()
            ->where('project_id', $project->id)
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        // 3. Recent activity
        $activity = ProjectActivity::query()
            ->where('project_id', $project->id)
            ->orderByDesc('occurred_at')
            ->limit($activityLimit)
            ->get()
            ->map(fn (ProjectActivity $a) => [
                'id'          => $a->id,
                'role'        => $a->role,
                'event_type'  => $a->event_type,
                'message'     => $a->message,
                'occurred_at' => optional($a->occurred_at)->toIso8601String(),
            ])->all();

        // 4. Pending handoffs (work waiting to be accepted)
        $pendingHandoffs = Handoff::query()
            ->whereHas('task', fn ($q) => $q->where('project_id', $project->id))
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(fn (Handoff $h) => [
                'id'                   => $h->id,
                'task_id'              => $h->task_id,
                'from_role'            => $h->from_role,
                'to_role'              => $h->to_role,
                'context'              => $h->context,
                'expected_deliverable' => $h->expected_deliverable,
                'created_at'           => optional($h->created_at)->toIso8601String(),
            ])->all();

        // 5. Recent decisions
        $decisions = Decision::query()
            ->where('project_id', $project->id)
            ->orderByDesc('decided_at')
            ->limit(10)
            ->get(['id', 'decision', 'decided_by_role', 'rationale', 'decided_at'])
            ->map(fn (Decision $d) => [
                'id'              => $d->id,
                'decision'        => $d->decision,
                'decided_by_role' => $d->decided_by_role,
                'rationale'       => $d->rationale,
                'decided_at'      => optional($d->decided_at)->toIso8601String(),
            ])->all();

        // 6. Milestones
        $milestones = ProjectMilestone::query()
            ->where('project_id', $project->id)
            ->orderBy('target_date')
            ->orderBy('created_at')
            ->get(['id', 'name', 'status', 'target_date', 'completed_at', 'owner_role'])
            ->map(fn (ProjectMilestone $m) => [
                'id'           => $m->id,
                'name'         => $m->name,
                'status'       => $m->status?->value ?? $m->status,
                'owner_role'   => $m->owner_role,
                'target_date'  => optional($m->target_date)->toDateString(),
                'completed_at' => optional($m->completed_at)->toIso8601String(),
            ])->all();

        // 7. Redis hot state
        $hotState = Redis::hgetall("fahim:project:{$project->id}:current") ?: null;

        // 8. Pending owner updates — these are the HIGHEST priority on resume
        $pendingUpdates = ProjectUpdate::query()
            ->where('project_id', $project->id)
            ->whereIn('status', \App\Enums\ProjectUpdateStatus::openValues())
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 WHEN 'low' THEN 4 END")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (ProjectUpdate $u) => [
                'id'             => $u->id,
                'title'          => $u->title,
                'description'    => $u->description,
                'kind'           => $u->kind?->value ?? $u->kind,
                'priority'       => $u->priority?->value ?? $u->priority,
                'status'         => $u->status?->value ?? $u->status,
                'suggested_role' => $u->suggested_role,
                'requested_by'   => $u->requested_by,
                'created_at'     => optional($u->created_at)->toIso8601String(),
            ])->all();

        // 9. Build resume_plan — concrete next actions
        $resumePlan = $this->buildResumePlan(
            $project,
            $openTasks,
            $pendingHandoffs,
            $taskCounts,
            $pendingUpdates,
        );

        return Response::structured([
            'project' => [
                'id'             => $project->id,
                'slug'           => $project->slug,
                'name'           => $project->name,
                'agent_status'   => $project->agent_status?->value ?? $project->agent_status,
                'current_phase'  => $project->current_phase,
                'current_role'   => $project->current_role,
                'started_at'     => optional($project->started_at)->toIso8601String(),
                'completed_at'   => optional($project->completed_at)->toIso8601String(),
                'repo_url'       => $project->repo_url,
                'staging_url'    => $project->staging_url,
                'production_url' => $project->production_url,
            ],
            'task_counts'      => $taskCounts,
            'pending_updates'  => $pendingUpdates,
            'open_tasks'       => $openTasks,
            'pending_handoffs' => $pendingHandoffs,
            'recent_decisions' => $decisions,
            'recent_activity'  => $activity,
            'milestones'       => $milestones,
            'hot_state'        => $hotState,
            'resume_plan'      => $resumePlan,
        ]);
    }

    /**
     * Concrete, ordered next-actions an orchestrator should take.
     */
    protected function buildResumePlan(
        $project,
        array $openTasks,
        array $pendingHandoffs,
        array $taskCounts,
        array $pendingUpdates = [],
    ): array {
        $actions = [];

        // Priority 0 (highest): owner-supplied updates that haven't been converted yet
        foreach ($pendingUpdates as $u) {
            // Skip if it's already in_progress or converted — those will surface via tasks
            if (in_array($u['status'], ['converted', 'in_progress'], true)) {
                continue;
            }
            $actions[] = [
                'priority'    => 'P0',
                'action'      => 'process_owner_update',
                'update_id'   => $u['id'],
                'title'       => $u['title'],
                'kind'        => $u['kind'],
                'suggested_role' => $u['suggested_role'],
                'instruction' => "OWNER FEEDBACK — Route to @Project-Manager via task tool. PM analyzes the update, breaks it into concrete tasks, then calls convert-update-to-tasks-tool with the task list (each task gets update_id={$u['id']}). The receiving role(s) then execute the normal task lifecycle.",
            ];
        }

        // Group open tasks by status
        $inProgress = array_values(array_filter($openTasks, fn ($t) => $t['status'] === 'in_progress'));
        $blocked    = array_values(array_filter($openTasks, fn ($t) => $t['status'] === 'blocked'));
        $pending    = array_values(array_filter($openTasks, fn ($t) => $t['status'] === 'pending'));

        // Priority 1: unblock blocked tasks
        foreach ($blocked as $t) {
            $actions[] = [
                'priority'    => 'P1',
                'action'      => 'unblock_task',
                'task_id'     => $t['id'],
                'owner_role'  => $t['owner_role'],
                'title'       => $t['title'],
                'blockers'    => $t['blockers'],
                'instruction' => "Task is BLOCKED. Read `blockers` field, resolve via handoff to the right role, then update-task-status-tool to in_progress.",
            ];
        }

        // Priority 2: accept pending handoffs
        foreach ($pendingHandoffs as $h) {
            $actions[] = [
                'priority'    => 'P2',
                'action'      => 'accept_handoff',
                'handoff_id'  => $h['id'],
                'task_id'     => $h['task_id'],
                'to_role'     => $h['to_role'],
                'instruction' => "Pending handoff to @{$h['to_role']}. Delegate the task subagent and have them mark in_progress.",
            ];
        }

        // Priority 3: resume in-progress tasks (these were running when the crash hit)
        foreach ($inProgress as $t) {
            $actions[] = [
                'priority'    => 'P3',
                'action'      => 'resume_in_progress_task',
                'task_id'     => $t['id'],
                'owner_role'  => $t['owner_role'],
                'title'       => $t['title'],
                'branch'      => $t['branch'],
                'pr_url'      => $t['pr_url'],
                'instruction' => "Re-delegate to @{$t['owner_role']} via task tool. They should read recent activity for context, check branch `{$t['branch']}` for in-flight work, and continue. If task is finished, call complete-task-tool. If not, emit a task_started activity event and keep going.",
            ];
        }

        // Priority 4: start next pending tasks (only after in-progress is moving)
        foreach (array_slice($pending, 0, 5) as $t) {
            $actions[] = [
                'priority'    => 'P4',
                'action'      => 'start_pending_task',
                'task_id'     => $t['id'],
                'owner_role'  => $t['owner_role'],
                'title'       => $t['title'],
                'instruction' => "Pending task waiting for @{$t['owner_role']}. Delegate when capacity allows.",
            ];
        }

        // Meta action
        if (empty($actions)) {
            $actions[] = [
                'priority'    => 'P0',
                'action'      => 'verify_completion',
                'instruction' => "No open tasks or owner updates. If agent_status is not 'launched', run `php artisan fahim:project:health <slug>` and either complete missing milestones or set-project-phase-tool(agent_status=launched).",
            ];
        }

        return $actions;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID to resume.')
                ->required(),
            'activity_limit' => $schema->integer()
                ->description('How many recent activity events to include (1-100, default 20).')
                ->default(20),
        ];
    }
}
