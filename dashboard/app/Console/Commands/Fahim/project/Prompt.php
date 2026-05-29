<?php

namespace App\Console\Commands\fahim\project;

use App\Models\Project;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('fahim:project:prompt {idOrSlug : Project UUID or slug} {--regenerate : Force rebuild from current data ignoring the saved prompt}')]
#[Description('Outputs the stored agent prompt for a project. AI agents call this after seeing a slug.')]
class Prompt extends Command
{
    public function handle(): int
    {
        $idOrSlug = (string) $this->argument('idOrSlug');

        $project = Project::query()
            ->with('client')
            ->where('slug', $idOrSlug)
            ->orWhere(function ($q) use ($idOrSlug) {
                if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $idOrSlug)) {
                    $q->where('id', $idOrSlug);
                }
            })
            ->first();

        if (! $project) {
            $this->error("Project not found: {$idOrSlug}");
            return self::FAILURE;
        }

        if ($this->option('regenerate')) {
            $this->line(Project::buildAgentPrompt($project));
            return self::SUCCESS;
        }

        $prompt = $project->agent_prompt ?: Project::buildAgentPrompt($project);
        $this->line($prompt);

        return self::SUCCESS;
    }
}
