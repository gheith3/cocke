<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectUpdateStatus;
use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Services\AgentActivityBroadcaster;
use App\Services\ProjectGuard;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Convert a pending ProjectUpdate (owner feedback) into 1..N concrete tasks. Called by @Project-Manager after analyzing the update. Each generated task is automatically linked to the update via update_id; the TaskObserver auto-promotes the update status to converted → in_progress → done as the tasks progress.')]
class ConvertUpdateToTasksTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request, AgentActivityBroadcaster $broadcaster): Response|ResponseFactory
    {
        $updateId = (string) $request->get('update_id');
        $update = ProjectUpdate::find($updateId);
        if (! $update) {
            return Response::error("ProjectUpdate not found: {$updateId}");
        }

        $project = $update->project;
        if (! $project) {
            return Response::error("Update {$updateId} has no project.");
        }

        $tasksInput = $request->get('tasks');
        if (! is_array($tasksInput) || empty($tasksInput)) {
            return Response::error('Provide a non-empty `tasks` array. Each item needs at least { title, owner_role }.');
        }

        // Move update to `converting` first
        $update->status = ProjectUpdateStatus::Converting;
        $update->saveQuietly();

        $created = [];
        $errors = [];

        foreach ($tasksInput as $i => $taskSpec) {
            if (! is_array($taskSpec)) {
                $errors[] = "tasks[{$i}] is not an object";
                continue;
            }

            $title = $taskSpec['title'] ?? null;
            $ownerRole = $taskSpec['owner_role'] ?? null;
            if (! $title || ! $ownerRole) {
                $errors[] = "tasks[{$i}] missing title or owner_role";
                continue;
            }

            if (! ProjectGuard::isValidRole($ownerRole)) {
                $errors[] = "tasks[{$i}].owner_role '{$ownerRole}' is not a valid Fahim role";
                continue;
            }

            try {
                $task = Task::create([
                    'project_id'      => $project->id,
                    'update_id'       => $update->id,
                    'title'           => (string) $title,
                    'description'     => (string) ($taskSpec['description'] ?? ''),
                    'type'            => (string) ($taskSpec['type'] ?? 'feature'),
                    'owner_role'      => ProjectGuard::normalizeRole((string) $ownerRole),
                    'status'          => (string) ($taskSpec['status'] ?? 'todo'),
                    'priority'        => (string) ($taskSpec['priority'] ?? $update->priority?->value ?? 'normal'),
                    'estimated_hours' => isset($taskSpec['estimated_hours']) ? (float) $taskSpec['estimated_hours'] : null,
                ]);

                $created[] = [
                    'task_id'    => $task->id,
                    'title'      => $task->title,
                    'owner_role' => $task->owner_role,
                    'priority'   => $task->priority?->value,
                ];
            } catch (\Throwable $e) {
                $errors[] = "tasks[{$i}] failed: " . $e->getMessage();
            }
        }

        if (empty($created)) {
            // Roll back the converting flag
            $update->status = ProjectUpdateStatus::Pending;
            $update->saveQuietly();
            return Response::error('No tasks were created. Errors: ' . json_encode($errors));
        }

        // Refresh — observer should have flipped status to converted already
        $update->refresh();

        // Broadcaster event covers the human-readable side
        try {
            $broadcaster->emit(
                $project,
                'Project-Manager',
                'update_converted',
                sprintf(
                    'Converted update "%s" into %d task(s)',
                    $update->title,
                    count($created)
                ),
                [
                    'update_id' => $update->id,
                    'task_count' => count($created),
                    'task_ids' => array_column($created, 'task_id'),
                ]
            );
        } catch (\Throwable $e) {
        }

        return Response::structured([
            'update_id'      => $update->id,
            'update_status'  => $update->status?->value,
            'project_id'     => $project->id,
            'tasks_created'  => count($created),
            'tasks'          => $created,
            'errors'         => $errors ?: null,
            'message'        => sprintf(
                'Created %d task(s) linked to update. When all tasks reach completed, the update auto-marks done.',
                count($created)
            ),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'update_id' => $schema->string()->description('UUID of the ProjectUpdate to convert.')->required(),
            'tasks' => $schema->array()
                ->description('Array of task specs. Each item: { title (required), owner_role (required, valid Fahim role), description, type, priority, status, estimated_hours }. PM should split a single update into the smallest reviewable units.')
                ->required(),
        ];
    }
}
