<?php

namespace App\Console\Commands\Fahim;

use App\Models\Project;
use App\Services\ProjectGuard;
use Illuminate\Console\Command;

class ProjectHealth extends Command
{
    protected $signature = 'fahim:project:health {slug} {--json}';

    protected $description = 'Run ProjectGuard checks on a Fahim project: role validity, open tasks, milestones, decisions, handoffs, reviews, launch blockers.';

    public function handle(): int
    {
        $slug = (string) $this->argument('slug');

        $project = Project::where('slug', $slug)->first() ?? Project::find($slug);
        if (! $project) {
            $this->error("Project not found: {$slug}");
            return self::FAILURE;
        }

        $summary = ProjectGuard::summary($project);

        if ($this->option('json')) {
            $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        $this->info("Project: {$project->name} ({$summary['slug']})");
        $this->line("  agent_status:  {$summary['agent_status']}");
        $this->line("  current_phase: " . ($summary['current_phase'] ?? '(none)'));
        $this->line("  current_role:  " . ($summary['current_role'] ?? '(none)') . ($summary['role_valid'] ? ' [OK]' : ' [INVALID]'));
        $this->newLine();
        $this->line("  open_tasks: {$summary['open_tasks']}");
        foreach ($summary['open_task_list'] as $t) {
            $this->line("    - [{$t['status']}] {$t['title']} ({$t['owner_role']})");
        }
        $this->newLine();
        $this->line("  milestones: {$summary['milestones']}");
        $this->line("  decisions:  {$summary['decisions']}");
        $this->line("  handoffs:   {$summary['handoffs']}");
        $this->line("  reviews:    {$summary['reviews']}");

        if (! empty($summary['launch_blockers'])) {
            $this->newLine();
            $this->warn('Launch blockers:');
            foreach ($summary['launch_blockers'] as $b) {
                $this->line("  - {$b}");
            }
        } else {
            $this->newLine();
            $this->info('No launch blockers. Project is ready to launch.');
        }

        return self::SUCCESS;
    }
}
