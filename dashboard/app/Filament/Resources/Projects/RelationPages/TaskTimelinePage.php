<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationPages;

use App\Models\TaskEvent;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class TaskTimelinePage extends RelationPage
{
    protected static ?string $title = 'Timeline';

    protected static string|BackedEnum|null $icon = 'heroicon-o-clock';

    protected static bool $isLazy = true;

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = TaskEvent::query()
            ->whereIn('task_id', $ownerRecord->tasks()->pluck('id'))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public function render(): View
    {
        /** @var \App\Models\Project $project */
        $project = $this->ownerRecord;

        $taskIds = $project->tasks()->pluck('id');

        $events = TaskEvent::query()
            ->with('task:id,title')
            ->whereIn('task_id', $taskIds)
            ->orderByDesc('occurred_at')
            ->limit(100)
            ->get()
            ->groupBy(fn ($e) => $e->occurred_at?->format('Y-m-d') ?? 'unknown');

        return view('filament.resources.projects.task-timeline-page', compact(
            'project',
            'events',
        ));
    }
}
