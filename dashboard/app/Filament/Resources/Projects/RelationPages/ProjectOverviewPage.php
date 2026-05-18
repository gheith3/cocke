<?php

declare(strict_types=1);

namespace App\Filament\Resources\Projects\RelationPages;

use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\ProjectActivity;
use App\Models\SkillOutcome;
use App\Models\SkillUsage;
use BackedEnum;
use Filament\Schemas\Schema;
use gheith3\FilamentRelationPages\RelationPage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Redis;
use Livewire\Attributes\On;

class ProjectOverviewPage extends RelationPage
{
    protected static ?string $title = 'Overview & Activity';

    protected static string|BackedEnum|null $icon = 'heroicon-o-chart-bar';

    public int $activityLimit = 50;

    // ── Livewire public properties (survive between renders) ─────────────────
    // Populated once in mount(), updated cheaply on Reverb events.
    // refreshStats() (wire:poll.60s) is the only place that re-runs DB queries.

    public array $activities    = [];
    public array $activityStats = ['total' => 0, 'roles' => [], 'by_event' => []];
    public array $hotState      = [];

    public array $taskStats     = [
        'total' => 0, 'open' => 0, 'completed' => 0,
        'blocked' => 0, 'bugs' => 0,
        'estimated_hours' => 0.0, 'actual_hours' => 0.0,
    ];
    public array $tasksByStatus = [];
    public array $tasksByRole   = [];

    public array $upcomingMilestones = [];
    public array $recentDecisions    = [];

    public int   $pendingUpdates     = 0;
    public array $recentUpdates      = [];

    public float $totalHoursLogged   = 0.0;
    public array $hoursByRole        = [];

    public array $handoffStats   = ['total' => 0, 'pending' => 0, 'accepted' => 0];
    public array $recentHandoffs = [];

    public array $reviewStats = ['total' => 0, 'approved' => 0, 'rejected' => 0];

    // ── Skill usage (NEW) ────────────────────────────────────────────────────
    // Tracks which skill recipes the agents loaded for this project, who
    // loaded them, the outcome (success/fail), and the top recipes.
    public array $skillStats = [
        'total_fetches'   => 0,   // count of skill_usages rows for this project
        'distinct_skills' => 0,   // unique skill_id count
        'applied'         => 0,   // skill_outcomes rows for this project (any success)
        'success_count'   => 0,
        'success_rate'    => null,
    ];
    public array $topSkills        = [];  // top-N skills by fetch count
    public array $skillsByRole     = [];  // [role => count]
    public array $skillsByCategory = [];  // [category => count]
    public array $recentSkillUses  = [];  // last N usages (for the side list)

    // ── RelationPage boilerplate ─────────────────────────────────────────────

    public function content(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->tasks()->count();
    }

    // ── Lifecycle ────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->refreshStats();
    }

    // ── Reverb listener ──────────────────────────────────────────────────────

    public function getListeners(): array
    {
        $projectId = $this->ownerRecord?->getKey();

        if (! $projectId) {
            return [];
        }

        return [
            "echo:project.{$projectId},.activity" => 'onActivity',
        ];
    }

    /**
     * Called on every Reverb broadcast from AgentActivityBroadcaster.
     *
     * The $payload already contains id/role/event_type/message/occurred_at
     * from ProjectActivityEvent::broadcastWith() — so we prepend it directly
     * without touching the database.
     *
     * The only external call here is 1 Redis HGETALL to refresh hot-state.
     */
    #[On('onActivity')]
    public function onActivity(array $payload = []): void
    {
        // 1. Prepend new event from broadcast payload — zero DB queries
        array_unshift($this->activities, [
            'id'          => $payload['id']          ?? uniqid('act_', true),
            'role'        => $payload['role']        ?? 'system',
            'event_type'  => $payload['event_type']  ?? 'chat',
            'message'     => $payload['message']     ?? '',
            'payload'     => $payload['payload']     ?? null,
            'occurred_at' => $payload['occurred_at'] ?? now()->toIso8601String(),
        ]);

        // Keep feed bounded
        if (count($this->activities) > $this->activityLimit) {
            $this->activities = array_slice($this->activities, 0, $this->activityLimit);
        }

        // 2. Cheap counter increments (no queries)
        $this->activityStats['total']++;

        $role      = $payload['role']       ?? 'system';
        $eventType = $payload['event_type'] ?? 'chat';

        $this->activityStats['roles'][$role] =
            ($this->activityStats['roles'][$role] ?? 0) + 1;
        $this->activityStats['by_event'][$eventType] =
            ($this->activityStats['by_event'][$eventType] ?? 0) + 1;

        arsort($this->activityStats['roles']);
        arsort($this->activityStats['by_event']);

        // 3. Smart task-stat nudge so the KPI strip stays accurate
        //    without a full DB reload.
        match ($eventType) {
            'task_completed' => (function () {
                $this->taskStats['completed']++;
                $this->taskStats['open'] = max(0, $this->taskStats['open'] - 1);
            })(),
            'task_started'   => (function () {
                // task already existed, just moved to in_progress — open count unchanged
            })(),
            'skill_used'     => $this->bumpSkillStatsFromPayload($payload),
            default          => null,
        };

        // 4. Refresh Redis hot-state — 1 HGETALL, no DB hit
        $this->loadHotState();
    }

    // ── Full stats refresh (called by wire:poll.60s) ─────────────────────────

    public function refreshStats(): void
    {
        /** @var \App\Models\Project $project */
        $project = $this->ownerRecord;

        // ── Task stats ───────────────────────────────────────────────────────
        $tasks = $project->tasks();

        $this->taskStats = [
            'total'           => (clone $tasks)->count(),
            'open'            => (clone $tasks)->whereIn('status', TaskStatus::active())->count(),
            'completed'       => (clone $tasks)->where('status', TaskStatus::Completed->value)->count(),
            'blocked'         => (clone $tasks)->where('status', TaskStatus::Blocked->value)->count(),
            'bugs'            => (clone $tasks)->where('type', TaskType::Bug->value)->count(),
            'estimated_hours' => (float) (clone $tasks)->sum('estimated_hours'),
            'actual_hours'    => (float) (clone $tasks)->sum('actual_hours'),
        ];

        $this->tasksByStatus = (clone $tasks)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $this->tasksByRole = (clone $tasks)
            ->selectRaw('owner_role, COUNT(*) as count')
            ->groupBy('owner_role')
            ->orderByDesc('count')
            ->pluck('count', 'owner_role')
            ->toArray();

        // ── Milestones ───────────────────────────────────────────────────────
        $this->upcomingMilestones = $project->milestones()
            ->whereNotIn('status', ['completed', 'missed'])
            ->orderBy('target_date')
            ->limit(6)
            ->get()
            ->map(fn ($m) => [
                'name'        => $m->name,
                'status'      => $m->status?->value,
                'statusLabel' => $m->status?->getLabel(),
                'statusColor' => $m->status?->getColor(),
                'target_date' => $m->target_date?->toDateString(),
                'target_past' => $m->target_date?->isPast() ?? false,
                'owner_role'  => $m->owner_role,
            ])
            ->toArray();

        // ── Decisions ────────────────────────────────────────────────────────
        $this->recentDecisions = $project->decisions()
            ->orderByDesc('decided_at')
            ->limit(6)
            ->get()
            ->map(fn ($d) => [
                'decision'       => $d->decision,
                'decided_by_role'=> $d->decided_by_role,
                'decided_at'     => $d->decided_at?->format('M j, Y'),
                'impact'         => $d->impact?->value,
                'impactLabel'    => $d->impact?->getLabel(),
                'impactColor'    => $d->impact?->getColor(),
                'status'         => $d->status?->value,
                'statusLabel'    => $d->status?->getLabel(),
                'statusColor'    => $d->status?->getColor(),
            ])
            ->toArray();

        // ── Owner updates ────────────────────────────────────────────────────
        $this->pendingUpdates = $project->updates()
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $this->recentUpdates = $project->updates()
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn ($u) => [
                'title'        => $u->title,
                'kind'         => $u->kind?->getLabel(),
                'status'       => $u->status?->value,
                'statusLabel'  => $u->status?->getLabel(),
                'statusColor'  => $u->status?->getColor(),
                'priority'     => $u->priority?->value,
                'priorityLabel'=> $u->priority?->getLabel(),
                'priorityColor'=> $u->priority?->getColor(),
                'age'          => $u->created_at->diffForHumans(),
            ])
            ->toArray();

        // ── Time logs ────────────────────────────────────────────────────────
        $this->totalHoursLogged = (float) $project->timeLogs()->sum('hours');

        $this->hoursByRole = $project->timeLogs()
            ->selectRaw('role, SUM(hours) as total')
            ->groupBy('role')
            ->orderByDesc('total')
            ->pluck('total', 'role')
            ->toArray();

        // ── Handoffs ─────────────────────────────────────────────────────────
        $this->handoffStats = [
            'total'    => $project->handoffs()->count(),
            'pending'  => $project->handoffs()->where('handoffs.status', 'pending')->count(),
            'accepted' => $project->handoffs()->where('handoffs.status', 'accepted')->count(),
        ];

        $this->recentHandoffs = $project->handoffs()
            ->with('task:id,title')
            ->where(fn ($q) => $q)        // fresh builder after with()
            ->orderByDesc('handoffs.created_at')
            ->limit(5)
            ->get()
            ->map(fn ($h) => [
                'task_title'          => $h->task?->title,
                'from_role'           => $h->from_role,
                'to_role'             => $h->to_role,
                'status'              => $h->status?->value,
                'statusLabel'         => $h->status?->getLabel(),
                'statusColor'         => $h->status?->getColor(),
                'expected_deliverable'=> $h->expected_deliverable,
            ])
            ->toArray();

        // ── Reviews ──────────────────────────────────────────────────────────
        $this->reviewStats = [
            'total'    => $project->reviews()->count(),
            'approved' => $project->reviews()->where('reviews.verdict', 'approved')->count(),
            'rejected' => $project->reviews()->where('reviews.verdict', 'rejected')->count(),
        ];

        // ── Activity feed (full reload on poll only) ─────────────────────────
        $this->activities = ProjectActivity::query()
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

        $this->activityStats = [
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

        // ── Skill usage (NEW) ────────────────────────────────────────────────
        $this->loadSkillStats();

        // ── Redis hot-state ───────────────────────────────────────────────────
        $this->loadHotState();
    }

    /**
     * Load skill usage + outcome rollups for this project.
     * One method, ~5 small queries — runs only on wire:poll.60s.
     */
    private function loadSkillStats(): void
    {
        $projectId = $this->ownerRecord->id;

        $usages = SkillUsage::query()->where('project_id', $projectId);

        $totalFetches   = (clone $usages)->count();
        $distinctSkills = (clone $usages)->distinct('skill_id')->count('skill_id');

        $applied      = SkillOutcome::query()->where('project_id', $projectId)->count();
        $successCount = SkillOutcome::query()->where('project_id', $projectId)->where('success', true)->count();

        $this->skillStats = [
            'total_fetches'   => $totalFetches,
            'distinct_skills' => $distinctSkills,
            'applied'         => $applied,
            'success_count'   => $successCount,
            'success_rate'    => $applied > 0 ? round($successCount / $applied, 2) : null,
        ];

        // Top skills by fetch count — join with skills for name + category + role
        $this->topSkills = SkillUsage::query()
            ->selectRaw('skill_usages.skill_id, COUNT(*) as fetches,
                MAX(skill_usages.occurred_at) as last_used,
                skills.slug, skills.name, skills.category, skills.role, skills.priority')
            ->join('skills', 'skills.id', '=', 'skill_usages.skill_id')
            ->where('skill_usages.project_id', $projectId)
            ->groupBy('skill_usages.skill_id', 'skills.slug', 'skills.name', 'skills.category', 'skills.role', 'skills.priority')
            ->orderByDesc('fetches')
            ->limit(8)
            ->get()
            ->map(fn ($row) => [
                'slug'      => $row->slug,
                'name'      => $row->name,
                'category'  => $row->category,
                'role'      => $row->role,
                'priority'  => (int) $row->priority,
                'fetches'   => (int) $row->fetches,
                'last_used' => $row->last_used ? \Illuminate\Support\Carbon::parse($row->last_used)->diffForHumans() : null,
            ])
            ->toArray();

        $this->skillsByRole = SkillUsage::query()
            ->where('project_id', $projectId)
            ->whereNotNull('role')
            ->selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->orderByDesc('count')
            ->pluck('count', 'role')
            ->toArray();

        $this->skillsByCategory = SkillUsage::query()
            ->selectRaw('skills.category, COUNT(*) as count')
            ->join('skills', 'skills.id', '=', 'skill_usages.skill_id')
            ->where('skill_usages.project_id', $projectId)
            ->groupBy('skills.category')
            ->orderByDesc('count')
            ->pluck('count', 'category')
            ->toArray();

        $this->recentSkillUses = SkillUsage::query()
            ->with('skill:id,slug,name,category')
            ->where('project_id', $projectId)
            ->orderByDesc('occurred_at')
            ->limit(8)
            ->get()
            ->map(fn ($u) => [
                'skill_slug' => $u->skill?->slug,
                'skill_name' => $u->skill?->name,
                'category'   => $u->skill?->category,
                'role'       => $u->role,
                'action'     => $u->action,
                'when'       => optional($u->occurred_at)->diffForHumans(),
            ])
            ->toArray();
    }

    /**
     * Cheap counter increments when a skill_used event arrives over Reverb.
     * No DB hit — we trust the broadcast payload.
     */
    private function bumpSkillStatsFromPayload(array $payload): void
    {
        $this->skillStats['total_fetches']++;

        $slug = $payload['skill_slug'] ?? null;
        $cat  = $payload['category']   ?? null;

        if ($slug) {
            $found = false;
            foreach ($this->topSkills as &$row) {
                if (($row['slug'] ?? null) === $slug) {
                    $row['fetches']  = ($row['fetches'] ?? 0) + 1;
                    $row['last_used'] = 'just now';
                    $found = true;
                    break;
                }
            }
            unset($row);
            if (! $found) {
                array_unshift($this->topSkills, [
                    'slug'      => $slug,
                    'name'      => $payload['skill_name'] ?? $slug,
                    'category'  => $cat,
                    'role'      => $payload['role'] ?? null,
                    'priority'  => (int) ($payload['priority'] ?? 50),
                    'fetches'   => 1,
                    'last_used' => 'just now',
                ]);
                $this->skillStats['distinct_skills']++;
            }
            // Keep the top-skills list bounded
            usort($this->topSkills, fn ($a, $b) => ($b['fetches'] ?? 0) <=> ($a['fetches'] ?? 0));
            $this->topSkills = array_slice($this->topSkills, 0, 8);
        }

        if ($cat) {
            $this->skillsByCategory[$cat] = ($this->skillsByCategory[$cat] ?? 0) + 1;
            arsort($this->skillsByCategory);
        }
    }

    // ── Render ────────────────────────────────────────────────────────────────
    // Zero queries — just passes already-computed public properties to the view.

    public function render(): View
    {
        return view('filament.resources.projects.project-overview-page', [
            'project' => $this->ownerRecord,
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function loadHotState(): void
    {
        try {
            $key            = "fahim:project:{$this->ownerRecord->id}:current";
            $this->hotState = Redis::hgetall($key) ?: [];
        } catch (\Throwable) {
            // Redis unavailable — hot-state stays stale, not fatal
        }
    }
}
