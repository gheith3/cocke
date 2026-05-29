<?php

declare(strict_types=1);

namespace App\Filament\Resources\Clients\RelationPages;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class ClientOverviewPage extends RelationPage
{
    protected static ?string $title = 'Overview';

    protected static string|BackedEnum|null $icon = 'heroicon-o-chart-bar';

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->projects()->count();
    }

    public function render(): View
    {
        /** @var \App\Models\Client $client */
        $client = $this->ownerRecord;

        $projects = $client->projects();

        $stats = [
            'total_projects'   => (clone $projects)->count(),
            'active_projects'  => (clone $projects)->whereIn('status', ProjectStatus::active())->count(),
            'launched'         => (clone $projects)->where('status', ProjectStatus::Launched->value)->count(),
            'contract_value'   => (float) ($client->contract_value ?? 0),
            'total_budget'     => (float) (clone $projects)->sum('budget'),
        ];

        $taskQuery = \App\Models\Task::query()
            ->whereIn('project_id', (clone $projects)->pluck('id'));

        $taskStats = [
            'total'      => (clone $taskQuery)->count(),
            'open'       => (clone $taskQuery)->whereIn('status', TaskStatus::active())->count(),
            'completed'  => (clone $taskQuery)->where('status', TaskStatus::Completed->value)->count(),
            'blocked'    => (clone $taskQuery)->where('status', TaskStatus::Blocked->value)->count(),
        ];

        $projectsByStatus = (clone $projects)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $recentProjects = (clone $projects)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('filament.resources.clients.client-overview-page', compact(
            'client',
            'stats',
            'taskStats',
            'projectsByStatus',
            'recentProjects',
        ));
    }
}
