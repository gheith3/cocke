<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ClearProjectRedisTool;
use App\Mcp\Tools\CompleteMilestoneTool;
use App\Mcp\Tools\CompleteTaskTool;
use App\Mcp\Tools\ConvertUpdateToTasksTool;
use App\Mcp\Tools\CreateHandoffTool;
use App\Mcp\Tools\CreateReviewTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\CreateUpdateTool;
use App\Mcp\Tools\CreateWorktreeTool;
use App\Mcp\Tools\DeleteAssetTool;
use App\Mcp\Tools\EmitActivityTool;
use App\Mcp\Tools\GetAssetUrlTool;
use App\Mcp\Tools\GetMetricsTool;
use App\Mcp\Tools\GetProjectHotStateTool;
use App\Mcp\Tools\GetProjectPromptTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\GetRoleStatusTool;
use App\Mcp\Tools\GetSkillTool;
use App\Mcp\Tools\ListAssetsTool;
use App\Mcp\Tools\ListPendingUpdatesTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\ListRoleQueuesTool;
use App\Mcp\Tools\AcquireGitLockTool;
use App\Mcp\Tools\CheckMergeReadinessTool;
use App\Mcp\Tools\ListSkillsTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\ListWorktreesTool;
use App\Mcp\Tools\LogDecisionTool;
use App\Mcp\Tools\LogSkillOutcomeTool;
use App\Mcp\Tools\MarkUpdateDoneTool;
use App\Mcp\Tools\PeekRoleQueueTool;
use App\Mcp\Tools\ReleaseGitLockTool;
use App\Mcp\Tools\RemoveWorktreeTool;
use App\Mcp\Tools\ResumeProjectTool;
use App\Mcp\Tools\ScaffoldProjectTool;
use App\Mcp\Tools\SetProjectPhaseTool;
use App\Mcp\Tools\UpdateTaskStatusTool;
use App\Mcp\Tools\UploadAssetFromPathTool;
use App\Mcp\Tools\UploadAssetTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Fahim Server')]
#[Version('0.11.0')]
#[Instructions(<<<'TXT'
This is the Fahim AI-Led Software Company control plane.

EVERY meaningful action MUST be logged via one of these tools — never
"silently" complete work. The dashboard's live feed, the Redis hot state,
the Postgres source of truth, and the Qdrant semantic memory all depend on
agents calling the right tool at the right moment.

## Tool catalog

Discovery
  - list-projects-tool        : enumerate projects (filter by status/client)
  - get-project-tool          : full intake JSON for a project
  - get-project-prompt-tool   : the orchestration prompt for this project
  - resume-project-tool       : reconstruct full state after a crash/stop; returns resume_plan
  - list-tasks-tool           : tasks on a project (filter by status/role/priority)
  - list-pending-updates-tool : OWNER FEEDBACK queue — must be checked on every Start/Resume

Work tracking
  - create-task-tool          : add a new task to a project
  - update-task-status-tool   : change status / owner / actual_hours
  - complete-task-tool        : MARK DONE with required summary + deliverables + links
  - create-handoff-tool       : explicit handoff with context + expected deliverable
  - create-review-tool        : record code/design/QA/security review verdict
  - log-decision-tool         : architecture/business decision with rationale
  - complete-milestone-tool   : mark a milestone done (creates it if missing)

Owner feedback loop (post-launch and in-flight)
  - create-update-tool        : log owner feedback / change request on a project
  - convert-update-to-tasks-tool : PM splits an update into 1..N linked tasks
  - mark-update-done-tool     : manually flip an update to done / deferred / cancelled

Orchestration
  - set-project-phase-tool    : advance phase + role + agent_status atomically
  - emit-activity-tool        : free-form activity event for the live feed

Live state (Redis-backed, no separate redis MCP needed)
  - get-role-status-tool      : is a role busy/idle/blocked?
  - list-role-queues-tool     : queue depth per role
  - peek-role-queue-tool      : next N task IDs queued for a role (with titles)
  - get-project-hot-state-tool: current role/phase/last_event for a project
  - get-metrics-tool          : all fahim:metric:* counters (filterable)
  - clear-project-redis-tool  : namespace-safe Redis reset for one project

Assets (MinIO-backed)
  - upload-asset-tool         : upload bytes (base64) to projects/<slug>/<role>/<file>,
                                creates project_assets row + emits asset_uploaded
  - upload-asset-from-path-tool : same as above but reads a local file path on the
                                  agent runner. Preferred for files > ~1MB.
  - list-assets-tool          : list assets for a project (filter by kind / role)
  - get-asset-url-tool        : resolve public URL for an asset by id or minio_key
  - delete-asset-tool         : remove an asset from MinIO and project_assets

Git worktrees (parallel-subagent isolation)
  - create-worktree-tool      : git worktree add for a branch under
                                Projects/<slug>/worktrees/<role-slug>/<branch>.
                                Creates branch from base_branch (default develop)
                                if it does not exist. Tracked in project_worktrees.
  - list-worktrees-tool       : list active worktrees for a project (refreshes
                                HEAD SHA + dirty state from disk by default).
  - remove-worktree-tool      : git worktree remove + prune + soft-delete row.
                                Refuses if dirty unless force=true. Optionally
                                deletes the local branch (remote untouched).

Scaffolding (clone template repos)
  - scaffold-project-tool     : clone template repos for all assigned stacks,
                                copy instructions_file from cloned repo to
                                docs/use-instructions.md + docs/stack.md.
                                Returns full report.

Skill library (verified, stack/role-aware recipes)
  - list-skills-tool          : discover applicable skills. Pass id_or_slug to
                                derive stacks from a project, role to scope to
                                a receiving agent, or stack to filter explicitly.
                                Universal skills (role/stack=null on the row)
                                are always included. Returns slug + name +
                                when_to_use so the orchestrator can cite slugs
                                when delegating.
  - get-skill-tool            : fetch the full recipe for one slug — numbered
                                instructions + checklist + examples + quality
                                score. Sub-agents call this for each cited slug
                                before coding.
  - log-skill-outcome-tool    : record success/failure after a task that used
                                a skill. Builds a quality signal over time so
                                weak skills can be rewritten / demoted.

Git coordination (multi-agent safety)
  - check-merge-readiness-tool: pre-flight check before merging. Verifies the
                                source branch exists, no conflicts, no critical
                                files would be deleted, required reviews are
                                approved, and the target branch is unlocked.
                                ALWAYS call before acquire-git-lock-tool.
  - acquire-git-lock-tool     : acquire an exclusive Redis-backed lock on a
                                branch before push/merge/deploy. Returns a
                                lock_token. Default TTL 30 min (auto-expires
                                to prevent deadlocks). If another agent holds
                                the lock, returns wait=true with holder info.
  - release-git-lock-tool     : release a lock using its token. Always call in
                                a finally-style flow — even if the operation
                                failed — so other agents are not blocked.

## Mandatory workflow

1. "Start project: <slug>"
   → list-pending-updates-tool (check for owner feedback FIRST)
   → get-project-prompt-tool → get-project-tool → set-project-phase-tool(planning)
   If updates exist, route them to @Project-Manager who calls
   convert-update-to-tasks-tool BEFORE starting normal kickoff.

1b. "Resume project: <slug>" (after a crash, restart, or new session)
   → list-pending-updates-tool (always check for owner feedback FIRST)
   → resume-project-tool — returns current phase/role, open tasks, pending handoffs,
     last 20 activity events, milestone progress, and a concrete resume_plan to execute.
     Pending updates go to the TOP of the plan (P0 — they're owner requests).

2. Picking up a task
   → list-skills-tool(role=<Your-Role>, id_or_slug=<project>)
   → get-skill-tool for each cited skill (read instructions + checklist)
   → update-task-status-tool(status=in_progress)
     (TaskObserver auto-broadcasts task_started — do NOT also call emit-activity-tool)

3. Finishing a task — NEVER just set status=completed
   → complete-task-tool with summary + deliverables + links (+ branch/PR/commit if code)
   → log-skill-outcome-tool for each skill you applied (success=true on green,
     success=false with notes if the recipe needs revision)

4. Handing off to another role
   → create-handoff-tool (re-assigns owner + records context)

5. Reviewing someone's work
   → create-review-tool (verdict + feedback + checklist)

6. Making a decision
   → log-decision-tool (rationale + alternatives + impact)

7. Wrapping a phase
   → complete-milestone-tool → set-project-phase-tool (next phase)

8. Pushing / merging / deploying — multi-agent SAFE flow
   → check-merge-readiness-tool (source → target)
   → acquire-git-lock-tool (target branch)
   → do the push / merge / deploy
   → release-git-lock-tool (always — even on failure)
   → emit-activity-tool(event_type=deploy) for deploys

9. Project launched
   → set-project-phase-tool(agent_status=launched)

All project-scoped tools accept either a slug or UUID via id_or_slug.

NEVER skip steps. If you completed work without calling complete-task-tool,
the dashboard, future agents, and the client will not know it happened.
TXT)]
class FahimServer extends Server
{
    /**
     * Default page size for tools/list responses. The framework default is 15,
     * but Fahim has ~30 tools. Clients (like opencode) may not follow the
     * pagination cursor, so we serve everything in one page.
     */
    public int $defaultPaginationLength = 100;

    /**
     * Max page size if a client requests more.
     */
    public int $maxPaginationLength = 100;

    protected array $tools = [
        // Discovery
        ListProjectsTool::class,
        GetProjectTool::class,
        GetProjectPromptTool::class,
        ResumeProjectTool::class,
        ListTasksTool::class,
        ListPendingUpdatesTool::class,

        // Work tracking
        CreateTaskTool::class,
        UpdateTaskStatusTool::class,
        CompleteTaskTool::class,
        CreateHandoffTool::class,
        CreateReviewTool::class,
        LogDecisionTool::class,
        CompleteMilestoneTool::class,

        // Owner feedback loop
        CreateUpdateTool::class,
        ConvertUpdateToTasksTool::class,
        MarkUpdateDoneTool::class,

        // Orchestration
        SetProjectPhaseTool::class,
        EmitActivityTool::class,

        // Live state (Redis-backed)
        GetRoleStatusTool::class,
        ListRoleQueuesTool::class,
        PeekRoleQueueTool::class,
        GetProjectHotStateTool::class,
        GetMetricsTool::class,
        ClearProjectRedisTool::class,

        // Assets (MinIO-backed)
        UploadAssetTool::class,
        UploadAssetFromPathTool::class,
        ListAssetsTool::class,
        GetAssetUrlTool::class,
        DeleteAssetTool::class,

        // Git worktrees (parallel-subagent isolation)
        CreateWorktreeTool::class,
        ListWorktreesTool::class,
        RemoveWorktreeTool::class,

        // Project scaffolding (clone template repos)
        ScaffoldProjectTool::class,

        // Skill library (verified, stack/role-aware recipes)
        ListSkillsTool::class,
        GetSkillTool::class,
        LogSkillOutcomeTool::class,

        // Git coordination (multi-agent safety)
        CheckMergeReadinessTool::class,
        AcquireGitLockTool::class,
        ReleaseGitLockTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
