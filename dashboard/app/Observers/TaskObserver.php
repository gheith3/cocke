<?php

namespace App\Observers;

use App\Enums\ProjectUpdateStatus;
use App\Enums\TaskEventType;
use App\Enums\TaskStatus;
use App\Models\ProjectUpdate;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Services\AgentActivityBroadcaster;
use App\Services\RedisStatusService;
use Illuminate\Support\Facades\Auth;

class TaskObserver
{
    public function __construct(
        protected RedisStatusService $redis,
        protected AgentActivityBroadcaster $broadcaster,
    ) {
    }

    public function created(Task $task): void
    {
        $this->logEvent($task, TaskEventType::Created, [
            'title'       => $task->title,
            'project_id'  => $task->project_id,
            'owner_role'  => $task->owner_role,
            'priority'    => $task->priority?->value,
            'update_id'   => $task->update_id,
        ]);

        $this->redis->incrementMetric('tasks:created:today');

        if ($task->owner_role) {
            $this->redis->enqueueTask($task->owner_role, (string) $task->id);
        }

        // Broadcast to the live dashboard feed (Reverb + project_activity row)
        $this->broadcastActivity(
            $task,
            'task_created',
            "Task created: {$task->title}",
            [
                'task_id'    => $task->id,
                'owner_role' => $task->owner_role,
                'priority'   => $task->priority?->value,
            ]
        );

        // If the task was spawned from a ProjectUpdate, flip the update's status
        // to `converted` (PM finished decomposing the update into tasks).
        if ($task->update_id) {
            $this->promoteUpdate($task, fromCreate: true);
        }
    }

    public function updated(Task $task): void
    {
        if ($task->wasChanged('status')) {
            $this->handleStatusChange($task);
        }

        if ($task->wasChanged('owner_role')) {
            $this->logEvent($task, TaskEventType::Handoff, [
                'from' => $task->getOriginal('owner_role'),
                'to'   => $task->owner_role,
            ]);

            $this->broadcastActivity(
                $task,
                'handoff',
                "Task handed off: {$task->getOriginal('owner_role')} → {$task->owner_role}",
                [
                    'task_id'     => $task->id,
                    'task_title'  => $task->title,
                    'from'        => $task->getOriginal('owner_role'),
                    'to'          => $task->owner_role,
                ]
            );

            if ($task->owner_role) {
                $this->redis->enqueueTask($task->owner_role, (string) $task->id);
                $this->redis->setRoleStatus($task->owner_role, 'busy');
            }
        }
    }

    protected function handleStatusChange(Task $task): void
    {
        $oldRaw = $task->getOriginal('status');
        $old = $oldRaw instanceof TaskStatus ? $oldRaw->value : (string) $oldRaw;
        $new = $task->status?->value;

        $type = match ($new) {
            TaskStatus::InProgress->value => TaskEventType::Started,
            TaskStatus::Blocked->value    => TaskEventType::Blocked,
            TaskStatus::Review->value     => TaskEventType::ReviewRequested,
            TaskStatus::Completed->value  => TaskEventType::Completed,
            TaskStatus::Cancelled->value  => TaskEventType::Cancelled,
            TaskStatus::Todo->value       => $old !== null ? TaskEventType::Reopened : TaskEventType::StatusChanged,
            default                       => TaskEventType::StatusChanged,
        };

        $this->logEvent($task, $type, [
            'from' => $old,
            'to'   => $new,
        ]);

        if ($task->owner_role) {
            $roleStatus = match ($new) {
                TaskStatus::InProgress->value => 'busy',
                TaskStatus::Blocked->value    => 'blocked',
                TaskStatus::Review->value     => 'review',
                TaskStatus::Completed->value,
                TaskStatus::Cancelled->value  => 'idle',
                default                       => 'idle',
            };
            $this->redis->setRoleStatus($task->owner_role, $roleStatus);
        }

        if ($new === TaskStatus::Completed->value) {
            $this->redis->incrementMetric('tasks:completed:today');
        }

        // Broadcast to the live dashboard feed (Reverb + project_activity row)
        $activityEventType = match ($new) {
            TaskStatus::InProgress->value => 'task_started',
            TaskStatus::Completed->value  => 'task_completed',
            TaskStatus::Blocked->value    => 'blocker',
            TaskStatus::Review->value     => 'review_requested',
            TaskStatus::Cancelled->value  => 'task_cancelled',
            default                       => 'status_update',
        };

        $messages = [
            'task_started'      => "Started: {$task->title}",
            'task_completed'    => "Completed: {$task->title}",
            'blocker'           => "Blocked: {$task->title}",
            'review_requested'  => "Review requested: {$task->title}",
            'task_cancelled'    => "Cancelled: {$task->title}",
            'status_update'     => "Status changed: {$task->title} ({$old} → {$new})",
        ];

        $this->broadcastActivity(
            $task,
            $activityEventType,
            $messages[$activityEventType] ?? "Task status changed: {$task->title}",
            [
                'task_id'    => $task->id,
                'task_title' => $task->title,
                'from'       => $old,
                'to'         => $new,
            ]
        );

        // Update parent ProjectUpdate state
        if ($task->update_id) {
            $this->promoteUpdate($task, fromCreate: false);
        }
    }

    /**
     * Emit a project_activity row + Reverb broadcast for a task lifecycle event.
     * Swallows errors — the task_events row + Redis state are the source of truth;
     * the live feed is best-effort.
     */
    protected function broadcastActivity(Task $task, string $eventType, string $message, array $payload = []): void
    {
        if (! $task->project_id) {
            return;
        }

        try {
            $project = $task->project;
            if (! $project) {
                return;
            }

            $this->broadcaster->emit(
                $project,
                $task->owner_role ?? 'system',
                $eventType,
                $message,
                $payload
            );
        } catch (\Throwable $e) {
            // Swallow — task_events + Redis already captured the state.
        }
    }

    /**
     * Promote the parent ProjectUpdate based on the state of its child tasks.
     *
     *   any child created  -> ensure update.status >= converted
     *   any child running  -> in_progress
     *   ALL children done  -> done (and emit update_completed)
     *   any child blocked  -> stays in_progress (blocker surfaced via task)
     */
    protected function promoteUpdate(Task $task, bool $fromCreate): void
    {
        /** @var ProjectUpdate|null $update */
        $update = ProjectUpdate::find($task->update_id);
        if (! $update) {
            return;
        }

        $project = $update->project;
        $childStatuses = $update->tasks()->pluck('status')->map(fn ($s) => $s instanceof TaskStatus ? $s->value : $s)->all();

        $hasOpen = array_filter($childStatuses, fn ($s) => in_array($s, [
            TaskStatus::Todo->value,
            TaskStatus::InProgress->value,
            TaskStatus::Blocked->value,
            TaskStatus::Review->value,
        ], true));

        $allCompleted = ! empty($childStatuses) && empty($hasOpen)
            && ! in_array(TaskStatus::Cancelled->value, $childStatuses, true);

        $previousStatus = $update->status instanceof ProjectUpdateStatus ? $update->status : ProjectUpdateStatus::from((string) $update->status);

        $newStatus = $previousStatus;

        if ($fromCreate) {
            // First child being created -> mark converted (if it was still pending/converting)
            if (in_array($previousStatus, [ProjectUpdateStatus::Pending, ProjectUpdateStatus::Converting], true)) {
                $newStatus = ProjectUpdateStatus::Converted;
                $update->converted_at = $update->converted_at ?: now();
            }
        }

        if (! empty($hasOpen) && in_array(TaskStatus::InProgress->value, $childStatuses, true)) {
            if (! in_array($previousStatus, [ProjectUpdateStatus::Done, ProjectUpdateStatus::Cancelled, ProjectUpdateStatus::Deferred], true)) {
                $newStatus = ProjectUpdateStatus::InProgress;
            }
        }

        if ($allCompleted) {
            $newStatus = ProjectUpdateStatus::Done;
            $update->completed_at = $update->completed_at ?: now();
        }

        if ($newStatus !== $previousStatus) {
            $update->status = $newStatus;
            $update->saveQuietly();

            if ($newStatus === ProjectUpdateStatus::Done && $project) {
                try {
                    $this->broadcaster->emit(
                        $project,
                        $task->owner_role ?? 'system',
                        'update_completed',
                        "Owner update resolved: {$update->title}",
                        ['update_id' => $update->id]
                    );
                } catch (\Throwable $e) {
                    // swallow broadcast errors; status flip is already saved
                }
            } elseif ($newStatus === ProjectUpdateStatus::Converted && $project) {
                try {
                    $this->broadcaster->emit(
                        $project,
                        $task->owner_role ?? 'Project-Manager',
                        'update_converted',
                        "Update converted to tasks: {$update->title}",
                        ['update_id' => $update->id, 'task_id' => $task->id]
                    );
                } catch (\Throwable $e) {
                }
            }
        }
    }

    protected function logEvent(Task $task, TaskEventType $type, array $payload = []): void
    {
        TaskEvent::create([
            'task_id'     => $task->id,
            'event_type'  => $type->value,
            'actor_role'  => $task->owner_role ?? $this->guessActorRole(),
            'payload'     => $payload,
            'occurred_at' => now(),
        ]);
    }

    protected function guessActorRole(): ?string
    {
        $user = Auth::user();
        if (! $user) return null;
        return $user->employee?->role?->value ?? null;
    }
}
