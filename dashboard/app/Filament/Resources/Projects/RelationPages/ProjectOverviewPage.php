<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationPages;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class ProjectOverviewPage extends RelationPage
{
    protected static ?string $title = 'Overview';

    protected static string|BackedEnum|null $icon = 'heroicon-o-chart-bar';

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->tasks()->count();
    }

    public function render(): View
    {
        /** @var \App\Models\Project $project */
        $project = $this->ownerRecord;

        $tasks = $project->tasks();

        $stats = [
            'total_tasks'      => (clone $tasks)->count(),
            'open_tasks'       => (clone $tasks)->whereIn('status', TaskStatus::active())->count(),
            'completed_tasks'  => (clone $tasks)->where('status', TaskStatus::Completed->value)->count(),
            'blocked_tasks'    => (clone $tasks)->where('status', TaskStatus::Blocked->value)->count(),
            'bugs'             => (clone $tasks)->where('type', TaskType::Bug->value)->count(),
            'estimated_hours'  => (float) (clone $tasks)->sum('estimated_hours'),
            'actual_hours'     => (float) (clone $tasks)->sum('actual_hours'),
        ];

        $tasksByStatus = (clone $tasks)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $tasksByRole = (clone $tasks)
            ->selectRaw('owner_role, COUNT(*) as count')
            ->groupBy('owner_role')
            ->orderByDesc('count')
            ->pluck('count', 'owner_role')
            ->toArray();

        $recentDecisions = $project->decisions()
            ->orderByDesc('decided_at')
            ->limit(5)
            ->get();

        $upcomingMilestones = $project->milestones()
            ->orderBy('target_date')
            ->limit(5)
            ->get();

        return view('filament.resources.projects.project-overview-page', compact(
            'project',
            'stats',
            'tasksByStatus',
            'tasksByRole',
            'recentDecisions',
            'upcomingMilestones',
        ));
    }
}
