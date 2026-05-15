<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationPages;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\ProjectActivity;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

class ProjectOverviewPage extends RelationPage
{
    protected static ?string $title = 'Overview & Activity';

    protected static string|BackedEnum|null $icon = 'heroicon-o-chart-bar';

    public int $activityLimit = 50;

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->tasks()->count();
    }

    public function getListeners(): array
    {
        $projectId = $this->ownerRecord?->getKey();

        if (! $projectId) {
            return [];
        }

        return [
            "echo:project.{$projectId},.activity" => 'onActivity',
            'refreshActivity'                      => '$refresh',
        ];
    }

    #[On('refreshActivity')]
    public function onActivity(array $payload = []): void
    {
        $this->dispatch('refreshActivity');
    }

    public function render(): View
    {
        /** @var \App\Models\Project $project */
        $project = $this->ownerRecord;

        // ── Task stats ──────────────────────────────────────────────────────
        $tasks = $project->tasks();

        $taskStats = [
            'total'           => (clone $tasks)->count(),
            'open'            => (clone $tasks)->whereIn('status', TaskStatus::active())->count(),
            'completed'       => (clone $tasks)->where('status', TaskStatus::Completed->value)->count(),
            'blocked'         => (clone $tasks)->where('status', TaskStatus::Blocked->value)->count(),
            'bugs'            => (clone $tasks)->where('type', TaskType::Bug->value)->count(),
            'estimated_hours' => (float) (clone $tasks)->sum('estimated_hours'),
            'actual_hours'    => (float) (clone $tasks)->sum('actual_hours'),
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

        // ── Milestones & decisions ───────────────────────────────────────────
        $upcomingMilestones = $project->milestones()
            ->whereNotIn('status', ['completed', 'missed'])
            ->orderBy('target_date')
            ->limit(6)
            ->get();

        $recentDecisions = $project->decisions()
            ->orderByDesc('decided_at')
            ->limit(6)
            ->get();

        // ── Owner updates ───────────────────────────────────────────────────
        $pendingUpdates = $project->updates()
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $recentUpdates = $project->updates()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // ── Time logs ───────────────────────────────────────────────────────
        $totalHoursLogged = (float) $project->timeLogs()->sum('hours');

        $hoursByRole = $project->timeLogs()
            ->selectRaw('role, SUM(hours) as total')
            ->groupBy('role')
            ->orderByDesc('total')
            ->pluck('total', 'role')
            ->toArray();

        // ── Handoffs ────────────────────────────────────────────────────────
        $handoffStats = [
            'total'    => $project->handoffs()->count(),
            'pending'  => $project->handoffs()->where('status', 'pending')->count(),
            'accepted' => $project->handoffs()->where('status', 'accepted')->count(),
        ];

        $recentHandoffs = $project->handoffs()
            ->with('task:id,title')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // ── Reviews ─────────────────────────────────────────────────────────
        $reviewStats = [
            'total'    => $project->reviews()->count(),
            'approved' => $project->reviews()->where('verdict', 'approved')->count(),
            'rejected' => $project->reviews()->where('verdict', 'rejected')->count(),
        ];

        // ── Activity feed ────────────────────────────────────────────────────
        $activities = ProjectActivity::query()
            ->where('project_id', $project->id)
            ->orderByDesc('occurred_at')
            ->limit($this->activityLimit)
            ->get()
            ->map(fn ($a) => [
                'id'          => $a->id,
                'role'        => $a->role ?? 'system',
                'event_type'  => $a->event_type,
                'message'     => $a->message,
                'payload'     => $a->payload,
                'occurred_at' => optional($a->occurred_at)->toIso8601String(),
            ])
            ->toArray();

        $activityStats = [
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

        return view('filament.resources.projects.project-overview-page', compact(
            'project',
            'taskStats',
            'tasksByStatus',
            'tasksByRole',
            'upcomingMilestones',
            'recentDecisions',
            'pendingUpdates',
            'recentUpdates',
            'totalHoursLogged',
            'hoursByRole',
            'handoffStats',
            'recentHandoffs',
            'reviewStats',
            'activities',
            'activityStats',
        ));
    }
}
