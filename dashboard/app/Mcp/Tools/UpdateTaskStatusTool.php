<?php

namespace App\Mcp\Tools;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Update a Fahim task: status, owner_role (for handoff), and/or actual_hours. The TaskObserver automatically writes task_events, updates Redis role status, and increments metrics on status/owner changes — do not duplicate that work. Use this to mark tasks in_progress, blocked, review, completed, etc., or to reassign work between roles.')]
class UpdateTaskStatusTool extends Tool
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

        $changes = [];

        if ($status = $request->get('status')) {
            $enum = TaskStatus::tryFrom((string) $status);
            if (! $enum) {
                return Response::error("Invalid status: {$status}");
            }
            $task->status = $enum;
            $changes[] = 'status';

            if ($enum === TaskStatus::Completed && ! $task->completed_at) {
                $task->completed_at = now();
                $changes[] = 'completed_at';
            }
        }

        if ($ownerRole = $request->get('owner_role')) {
            $task->owner_role = (string) $ownerRole;
            $changes[] = 'owner_role';
        }

        if (($actual = $request->get('actual_hours')) !== null) {
            $task->actual_hours = (float) $actual;
            $changes[] = 'actual_hours';
        }

        if (empty($changes)) {
            return Response::error('No changes provided. Supply at least one of: status, owner_role, actual_hours.');
        }

        $task->save();
        $task->refresh();

        return Response::structured([
            'task_id'      => $task->id,
            'project_id'   => $task->project_id,
            'title'        => $task->title,
            'status'       => $task->status?->value,
            'owner_role'   => $task->owner_role,
            'actual_hours' => $task->actual_hours,
            'completed_at' => optional($task->completed_at)->toIso8601String(),
            'changed'      => $changes,
            'note'         => 'TaskObserver has logged task_events and updated Redis role status / metrics.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->string()
                ->description('UUID of the task to update.')
                ->required(),
            'status' => $schema->string()
                ->description('New status: todo, in_progress, blocked, review, completed, cancelled.')
                ->enum(['todo', 'in_progress', 'blocked', 'review', 'completed', 'cancelled']),
            'owner_role' => $schema->string()
                ->description('Reassign task to a new role, e.g. Backend-Developer. Triggers a handoff event.'),
            'actual_hours' => $schema->number()
                ->description('Update the actual hours spent on this task.'),
        ];
    }
}
