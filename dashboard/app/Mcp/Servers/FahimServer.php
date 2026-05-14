<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\EmitActivityTool;
use App\Mcp\Tools\GetProjectPromptTool;
use App\Mcp\Tools\GetProjectTool;
use App\Mcp\Tools\ListProjectsTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\SetProjectPhaseTool;
use App\Mcp\Tools\UpdateTaskStatusTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Fahim Server')]
#[Version('0.1.0')]
#[Instructions(<<<'TXT'
This is the Fahim AI-Led Software Company control plane.

Use these tools to:
  - Discover projects: list_projects, get_project, get_project_prompt
  - Track work: list_tasks, update_task_status
  - Coordinate agents: set_project_phase (for major phase handoffs)
  - Stream live updates to the dashboard: emit_activity (task_started,
    task_completed, decision_logged, asset_uploaded, deploy, chat, ...)

Workflow:
  1. User says "Start project: <slug>". Call get_project_prompt to read the
     orchestration prompt, then get_project for the full intake JSON.
  2. As you work, call emit_activity for every meaningful event so the
     dashboard's live feed (Reverb websockets) stays current.
  3. On big phase changes, call set_project_phase. This stamps started_at on
     first move out of draft and updates current_phase / current_role /
     agent_status atomically.
  4. When you create or modify tasks, the TaskObserver auto-writes
     task_events and updates Redis. Just call update_task_status — do not
     duplicate event logging.

All project-scoped tools accept either a slug or UUID via id_or_slug.
TXT)]
class FahimServer extends Server
{
    protected array $tools = [
        ListProjectsTool::class,
        GetProjectTool::class,
        GetProjectPromptTool::class,
        ListTasksTool::class,
        UpdateTaskStatusTool::class,
        SetProjectPhaseTool::class,
        EmitActivityTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
