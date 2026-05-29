<?php

namespace App\Mcp\Tools;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Complete a Fahim task with full summary, deliverables, links, and optional branch/PR/commit metadata. This marks the task as completed, stamps completed_at, and triggers the TaskObserver to emit task_completed events. Use this instead of update-task-status-tool when you are DONE with the work.')]
class CompleteTaskTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $taskId = (string) $request->get('task_id');
        if (! Str::isUuid($taskId)) {
            return Response::error("task_id must be a UUID: {$taskId}");
        }

        $task = Task::find($taskId);
        if (! $task) {
            return Response::error("Task not found: {$taskId}");
        }

        $task->summary     = (string) $request->get('summary', '');
        $task->deliverables = $request->array('deliverables') ?? [];
        $task->links       = $request->array('links') ?? [];
        $task->blockers    = (string) $request->get('blockers', '');
        $task->branch      = $request->get('branch') ? (string) $request->get('branch') : null;
        $task->pr_url      = $request->get('pr_url') ? (string) $request->get('pr_url') : null;
        $task->commit_sha  = $request->get('commit_sha') ? (string) $request->get('commit_sha') : null;
        $task->actual_hours = $request->get('actual_hours') ? (float) $request->get('actual_hours') : null;
        $task->status      = TaskStatus::Completed;

        $task->save();
        $task->refresh();

        return Response::structured([
            'task_id'      => $task->id,
            'title'        => $task->title,
            'status'       => $task->status?->value,
            'summary'      => $task->summary,
            'deliverables' => $task->deliverables,
            'links'        => $task->links,
            'completed_at' => optional($task->completed_at)->toIso8601String(),
            'message'      => 'Task completed. TaskObserver has logged task_events and updated Redis role status / metrics.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->string()->description('UUID of the task to complete.')->required(),
            'summary' => $schema->string()->description('Human-readable summary of what was done.')->required(),
            'deliverables' => $schema->array()->description('List of deliverable items, e.g. ["Hero section component", "/api/courses endpoint", "Stripe webhook handler"]'),
            'links' => $schema->array()->description('Relevant links: PR URL, Figma file, staging preview, etc.'),
            'blockers' => $schema->string()->description('Any blockers encountered and how they were resolved.'),
            'branch' => $schema->string()->description('Git branch name, e.g. feat/FH-20260514-001-hero-section.'),
            'pr_url' => $schema->string()->description('Pull request URL.'),
            'commit_sha' => $schema->string()->description('Merge commit SHA (40 chars).'),
            'actual_hours' => $schema->number()->description('Actual hours spent on this task.'),
        ];
    }
}
