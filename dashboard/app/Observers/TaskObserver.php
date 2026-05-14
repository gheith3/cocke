<?php

namespace App\Observers;

use App\Enums\TaskEventType;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Services\RedisStatusService;
use Illuminate\Support\Facades\Auth;

class TaskObserver
{
    public function __construct(protected RedisStatusService $redis)
    {
    }

    public function created(Task $task): void
    {
        $this->logEvent($task, TaskEventType::Created, [
            'title'       => $task->title,
            'project_id'  => $task->project_id,
            'owner_role'  => $task->owner_role,
            'priority'    => $task->priority?->value,
        ]);

        $this->redis->incrementMetric('tasks:created:today');

        if ($task->owner_role) {
            $this->redis->enqueueTask($task->owner_role, (string) $task->id);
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

            if ($task->owner_role) {
                $this->redis->enqueueTask($task->owner_role, (string) $task->id);
                $this->redis->setRoleStatus($task->owner_role, 'busy');
            }
        }
    }

    protected function handleStatusChange(Task $task): void
    {
        $old = $task->getOriginal('status');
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
