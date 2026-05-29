<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Models\Project;
use App\Models\ProjectActivity;
use Filament\Widgets\Widget;
use Livewire\Attributes\On;

class LiveActivityWidget extends Widget
{
    protected string $view = 'filament.resources.projects.widgets.live-activity-widget';

    public ?Project $record = null;

    /** @var array<int, array<string, mixed>> */
    public array $activities = [];

    public int $limit = 30;

    protected int|string|array $columnSpan = 'full';

    public function mount(): void
    {
        $this->loadActivities();
    }

    /**
     * Echo will trigger an event named ".activity" on channel project.{id}.
     * Livewire 3 listens via the dynamic getListeners().
     */
    public function getListeners(): array
    {
        if (! $this->record) {
            return [];
        }

        // Echo events fired with broadcastAs('activity') arrive as ".activity"
        return [
            "echo:project.{$this->record->id},.activity" => 'onActivity',
            'refreshActivity' => 'loadActivities',
        ];
    }

    public function onActivity(array $payload): void
    {
        // Prepend new event; trim to limit
        array_unshift($this->activities, [
            'id'         => $payload['id'] ?? null,
            'role'       => $payload['role'] ?? 'system',
            'event_type' => $payload['event_type'] ?? 'chat',
            'message'    => $payload['message'] ?? '',
            'occurred_at' => $payload['occurred_at'] ?? now()->toIso8601String(),
        ]);
        $this->activities = array_slice($this->activities, 0, $this->limit);
    }

    public function loadActivities(): void
    {
        if (! $this->record) {
            $this->activities = [];
            return;
        }

        $this->activities = ProjectActivity::query()
            ->where('project_id', $this->record->id)
            ->orderByDesc('occurred_at')
            ->limit($this->limit)
            ->get()
            ->map(fn (ProjectActivity $a) => [
                'id'         => $a->id,
                'role'       => $a->role,
                'event_type' => $a->event_type,
                'message'    => $a->message,
                'occurred_at' => optional($a->occurred_at)->toIso8601String(),
            ])
            ->toArray();
    }
}
