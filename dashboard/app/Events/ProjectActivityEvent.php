<?php

namespace App\Events;

use App\Models\ProjectActivity;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProjectActivityEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ProjectActivity $activity)
    {
    }

    /**
     * Broadcast on a public channel scoped to the project.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("project.{$this->activity->project_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'activity';
    }

    public function broadcastWith(): array
    {
        return [
            'id'         => $this->activity->id,
            'project_id' => $this->activity->project_id,
            'role'       => $this->activity->role,
            'event_type' => $this->activity->event_type,
            'message'    => $this->activity->message,
            'payload'    => $this->activity->payload,
            'occurred_at' => optional($this->activity->occurred_at)->toIso8601String(),
        ];
    }
}
