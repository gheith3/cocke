<?php

namespace App\Filament\Widgets;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\AlertLog;
use App\Models\Project;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FahimStatsOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Fahim Overview';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $openTasks    = Task::open()->count();
        $blockedTasks = Task::where('status', TaskStatus::Blocked->value)->count();
        $openBugs     = Task::where('type', TaskType::Bug->value)
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->count();
        $activeProjects = Project::active()->count();
        $openAlerts   = AlertLog::whereNull('resolved_at')->count();

        return [
            Stat::make('Open Tasks', $openTasks)
                ->description('Todo / In Progress / Review / Blocked')
                ->descriptionIcon('heroicon-o-clipboard-document-list')
                ->color('primary'),

            Stat::make('Blocked', $blockedTasks)
                ->description('Tasks currently blocked')
                ->descriptionIcon('heroicon-o-no-symbol')
                ->color($blockedTasks > 0 ? 'danger' : 'success'),

            Stat::make('Open Bugs', $openBugs)
                ->description('Unresolved bug tasks')
                ->descriptionIcon('heroicon-o-bug-ant')
                ->color($openBugs > 0 ? 'warning' : 'success'),

            Stat::make('Active Projects', $activeProjects)
                ->description('In planning, design, dev, testing or deployed')
                ->descriptionIcon('heroicon-o-briefcase')
                ->color('info'),

            Stat::make('Open Alerts', $openAlerts)
                ->description('Unresolved monitoring alerts')
                ->descriptionIcon('heroicon-o-bell-alert')
                ->color($openAlerts > 0 ? 'danger' : 'success'),
        ];
    }
}
