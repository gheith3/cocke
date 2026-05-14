<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationPages;

use App\Models\ProjectActivity;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class LiveActivityPage extends RelationPage
{
    protected static ?string $title = 'Live Activity';

    protected static string|BackedEnum|null $icon = 'heroicon-o-bolt';

    public int $limit = 50;

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = ProjectActivity::query()
            ->where('project_id', $ownerRecord->getKey())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    /**
     * Listen for Echo broadcasts on channel project.{id} (event ".activity")
     * plus a local refresh hook.
     */
    public function getListeners(): array
    {
        $projectId = $this->ownerRecord?->getKey();

        if (! $projectId) {
            return [];
        }

        return [
            "echo:project.{$projectId},.activity" => 'onActivity',
            'refreshActivity' => '$refresh',
        ];
    }

    public function onActivity(array $payload): void
    {
        // Triggers Livewire re-render — render() will re-query fresh rows.
        $this->dispatch('refreshActivity');
    }

    public function render(): View
    {
        /** @var \App\Models\Project $project */
        $project = $this->ownerRecord;

        $activities = ProjectActivity::query()
            ->where('project_id', $project->id)
            ->orderByDesc('occurred_at')
            ->limit($this->limit)
            ->get()
            ->map(fn (ProjectActivity $a) => [
                'id'          => $a->id,
                'role'        => $a->role ?? 'system',
                'event_type'  => $a->event_type,
                'message'     => $a->message,
                'payload'     => $a->payload,
                'occurred_at' => optional($a->occurred_at)->toIso8601String(),
            ])
            ->toArray();

        $stats = [
            'total'    => ProjectActivity::where('project_id', $project->id)->count(),
            'roles'    => ProjectActivity::where('project_id', $project->id)
                ->selectRaw('role, COUNT(*) as count')
                ->groupBy('role')
                ->orderByDesc('count')
                ->pluck('count', 'role')
                ->toArray(),
            'by_event' => ProjectActivity::where('project_id', $project->id)
                ->selectRaw('event_type, COUNT(*) as count')
                ->groupBy('event_type')
                ->orderByDesc('count')
                ->pluck('count', 'event_type')
                ->toArray(),
        ];

        return view('filament.resources.projects.live-activity-page', compact(
            'project',
            'activities',
            'stats',
        ));
    }
}
