<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Events\ProjectActivityEvent;
use App\Models\Project;
use App\Models\ProjectActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class AgentActivityBroadcaster
{
    /**
     * Emit a single activity event for a project. Atomically:
     *   1. Inserts a project_activity row
     *   2. Updates Redis hash fahim:project:{id}:current
     *   3. Broadcasts ProjectActivityEvent over websockets
     */
    public function emit(
        Project $project,
        string $role,
        string $eventType,
        string $message,
        array $payload = []
    ): ProjectActivity {
        $activity = DB::transaction(function () use ($project, $role, $eventType, $message, $payload) {
            return ProjectActivity::create([
                'project_id' => $project->id,
                'role'       => $role,
                'event_type' => $eventType,
                'message'    => $message,
                'payload'    => $payload ?: null,
                'occurred_at' => now(),
            ]);
        });

        // Hot-state in Redis
        $hashKey = "fahim:project:{$project->id}:current";
        Redis::hmset($hashKey, [
            'role'       => $role,
            'phase'      => $project->current_phase ?? '',
            'last_event' => $eventType,
            'message'    => $message,
            'ts'         => $activity->occurred_at->toIso8601String(),
        ]);
        Redis::expire($hashKey, 86400);

        // Counters
        Redis::incr("fahim:metric:activity:total");
        Redis::incr("fahim:metric:activity:project:{$project->id}");

        // Broadcast (no-op if broadcaster not yet installed or Reverb is offline)
        if (class_exists(ProjectActivityEvent::class)) {
            try {
                event(new ProjectActivityEvent($activity));
            } catch (\Throwable $e) {
                Log::warning('ProjectActivityEvent broadcast failed', [
                    'project_id' => $project->id,
                    'activity_id' => $activity->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $activity;
    }

    /**
     * Move a project to a new phase / role and emit a phase_change event.
     */
    public function setPhase(
        Project $project,
        string $phase,
        ?string $role = null,
        ?AgentStatus $agentStatus = null
    ): ProjectActivity {
        $previousPhase = $project->current_phase;
        $previousRole  = $project->current_role;

        $project->current_phase = $phase;
        if ($role !== null) {
            $project->current_role = $role;
        }
        if ($agentStatus !== null) {
            $project->agent_status = $agentStatus->value;
        }
        if ($project->started_at === null && $agentStatus !== AgentStatus::Draft) {
            $project->started_at = now();
        }
        if ($agentStatus === AgentStatus::Launched) {
            $project->completed_at = now();
        }
        $project->save();

        return $this->emit(
            $project,
            $role ?? $previousRole ?? 'system',
            'phase_change',
            "Phase changed to {$phase}" . ($role ? " (handed to {$role})" : ''),
            [
                'previous_phase' => $previousPhase,
                'previous_role'  => $previousRole,
                'new_phase'      => $phase,
                'new_role'       => $role,
                'agent_status'   => $agentStatus?->value,
            ]
        );
    }

    /**
     * Convenience helpers for the most common event types.
     */
    public function taskStarted(Project $project, string $role, string $taskTitle, ?string $taskId = null): ProjectActivity
    {
        return $this->emit($project, $role, 'task_started', "Started: {$taskTitle}", ['task_id' => $taskId]);
    }

    public function taskCompleted(Project $project, string $role, string $taskTitle, ?string $taskId = null): ProjectActivity
    {
        return $this->emit($project, $role, 'task_completed', "Completed: {$taskTitle}", ['task_id' => $taskId]);
    }

    public function assetUploaded(Project $project, string $role, string $filename, string $kind, ?string $publicUrl = null): ProjectActivity
    {
        return $this->emit($project, $role, 'asset_uploaded', "Uploaded {$kind}: {$filename}", [
            'filename'   => $filename,
            'kind'       => $kind,
            'public_url' => $publicUrl,
        ]);
    }

    public function decisionLogged(Project $project, string $role, string $title, ?string $decisionId = null): ProjectActivity
    {
        return $this->emit($project, $role, 'decision_logged', "Decision: {$title}", ['decision_id' => $decisionId]);
    }

    public function chat(Project $project, string $role, string $message): ProjectActivity
    {
        return $this->emit($project, $role, 'chat', $message);
    }
}
