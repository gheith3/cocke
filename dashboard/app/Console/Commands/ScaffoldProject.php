<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\ProjectScaffoldService;
use Illuminate\Console\Command;

class ScaffoldProject extends Command
{
    protected $signature = 'fahim:project:scaffold {slug}';

    protected $description = 'Clone template repos and scaffold the project folder for a given project slug.';

    public function handle(ProjectScaffoldService $service): int
    {
        $slug = $this->argument('slug');
        $project = Project::where('slug', $slug)->first();

        if (! $project) {
            $this->error("Project not found: {$slug}");
            return self::FAILURE;
        }

        $this->info("Scaffolding project: {$project->name} ({$slug})");

        $report = $service->scaffold($project);

        if (! empty($report['warnings'])) {
            foreach ($report['warnings'] as $warning) {
                $this->warn($warning);
            }
        }

        $this->info('Stacks cloned: ' . count($report['stacks']));
        $this->info('Files created:');
        foreach ($report['files_created'] as $file) {
            $this->line("  - {$file}");
        }

        $this->info("Done. Project folder: {$report['base_path']}");

        return self::SUCCESS;
    }
}
