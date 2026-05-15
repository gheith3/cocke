<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ClearProjectRedisTool;
use App\Mcp\Tools\CompleteMilestoneTool;
use App\Mcp\Tools\CompleteTaskTool;
use App\Mcp\Tools\CreateHandoffTool;
use App\Mcp\Tools\CreateReviewTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\EmitActivityTool;
use App\Mcp\Tools\GetAssetUrlTool;
use App\Mcp\Tools\GetMetricsTool;
use App\Mcp\Tools\GetProjectHotStateTool;
use App\Mcp\Tools\GetProjectPromptTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\GetRoleStatusTool;
use App\Mcp\Tools\ListAssetsTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\ListRoleQueuesTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\LogDecisionTool;
use App\Mcp\Tools\PeekRoleQueueTool;
use App\Mcp\Tools\SetProjectPhaseTool;
use App\Mcp\Tools\UpdateTaskStatusTool;
use App\Mcp\Tools\UploadAssetTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Fahim Server')]
#[Version('0.4.0')]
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
  - list-tasks-tool           : tasks on a project (filter by status/role/priority)

Work tracking
  - create-task-tool          : add a new task to a project
  - update-task-status-tool   : change status / owner / actual_hours
  - complete-task-tool        : MARK DONE with required summary + deliverables + links
  - create-handoff-tool       : explicit handoff with context + expected deliverable
  - create-review-tool        : record code/design/QA/security review verdict
  - log-decision-tool         : architecture/business decision with rationale
  - complete-milestone-tool   : mark a milestone done (creates it if missing)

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
  - list-assets-tool          : list assets for a project (filter by kind / role)
  - get-asset-url-tool        : resolve public URL for an asset by id or minio_key

## Mandatory workflow

1. "Start project: <slug>"
   → get-project-prompt-tool → get-project-tool → set-project-phase-tool(planning)

2. Picking up a task
   → update-task-status-tool(status=in_progress) → emit-activity-tool(task_started)

3. Finishing a task — NEVER just set status=completed
   → complete-task-tool with summary + deliverables + links (+ branch/PR/commit if code)

4. Handing off to another role
   → create-handoff-tool (re-assigns owner + records context)

5. Reviewing someone's work
   → create-review-tool (verdict + feedback + checklist)

6. Making a decision
   → log-decision-tool (rationale + alternatives + impact)

7. Wrapping a phase
   → complete-milestone-tool → set-project-phase-tool (next phase)

8. Deploying
   → emit-activity-tool(event_type=deploy)

9. Project launched
   → set-project-phase-tool(agent_status=launched)

All project-scoped tools accept either a slug or UUID via id_or_slug.

NEVER skip steps. If you completed work without calling complete-task-tool,
the dashboard, future agents, and the client will not know it happened.
TXT)]
class FahimServer extends Server
{
    protected array $tools = [
        // Discovery
        ListProjectsTool::class,
        GetProjectTool::class,
        GetProjectPromptTool::class,
        ListTasksTool::class,

        // Work tracking
        CreateTaskTool::class,
        UpdateTaskStatusTool::class,
        CompleteTaskTool::class,
        CreateHandoffTool::class,
        CreateReviewTool::class,
        LogDecisionTool::class,
        CompleteMilestoneTool::class,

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
        ListAssetsTool::class,
        GetAssetUrlTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
