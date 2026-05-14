<?php

namespace App\Console\Commands\Fahim;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class MetricsReconcile extends Command
{
    protected $signature = 'fahim:metrics:reconcile {--dry-run}';

    protected $description = 'Recompute Redis fahim:metric:* counters from Postgres truth. Safe to run anytime; only updates derived state, never source data.';

    public function handle(): int
    {
        $today = now()->startOfDay();

        $metrics = [
            'tasks:open'              => Task::whereIn('status', TaskStatus::active())->count(),
            'tasks:completed:today'   => Task::where('status', TaskStatus::Completed->value)
                                            ->whereDate('completed_at', $today)
                                            ->count(),
            'tasks:created:today'     => Task::whereDate('created_at', $today)->count(),
            'tasks:blocked'           => Task::where('status', TaskStatus::Blocked->value)->count(),
            'bugs:open'               => Task::where('type', TaskType::Bug->value)
                                            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
                                            ->count(),
            'projects:active'         => Project::whereIn('status', ProjectStatus::active())->count(),
            'projects:launched'       => Project::where('status', ProjectStatus::Launched->value)->count(),
            'projects:total'          => Project::count(),
            'clients:total'           => \App\Models\Client::count(),
        ];

        $this->table(['Metric', 'Computed Value', 'Was'], collect($metrics)->map(function ($v, $k) {
            $was = Redis::get("fahim:metric:{$k}") ?? '—';
            return [$k, (string) $v, (string) $was];
        })->values()->toArray());

        if ($this->option('dry-run')) {
            $this->warn('--dry-run: Redis not updated.');
            return self::SUCCESS;
        }

        foreach ($metrics as $k => $v) {
            Redis::set("fahim:metric:{$k}", $v);
        }
        Redis::set('fahim:metric:reconciled_at', now()->toIso8601String());

        $this->info('Reconciled ' . count($metrics) . ' metrics in Redis.');
        return self::SUCCESS;
    }
}
