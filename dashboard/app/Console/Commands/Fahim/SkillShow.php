<?php

namespace App\Console\Commands\Fahim;

use App\Models\Skill;
use Illuminate\Console\Command;

class SkillShow extends Command
{
    protected $signature = 'fahim:skill:show {slug} {--json}';

    protected $description = 'Print the full skill recipe (instructions + checklist + examples) for a given slug.';

    public function handle(): int
    {
        $slug = (string) $this->argument('slug');

        $skill = Skill::with('stack')->where('slug', $slug)->first();
        if (! $skill) {
            $this->error("Skill not found: {$slug}");
            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line(json_encode($skill->toArray() + [
                'stack' => $skill->stack?->only(['id', 'slug', 'name']),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        $stack = $skill->stack ? $skill->stack->slug : 'any';
        $role  = $skill->role ?: 'any';

        $this->line("════════════════════════════════════════════════════════════════");
        $this->line("SKILL: {$skill->name}");
        $this->line("slug={$skill->slug}  role={$role}  stack={$stack}  category={$skill->category}  priority={$skill->priority}  v{$skill->version}");
        $this->line("════════════════════════════════════════════════════════════════");
        $this->newLine();

        if ($skill->when_to_use) {
            $this->line("WHEN TO USE");
            $this->line(trim($skill->when_to_use));
            $this->newLine();
        }

        if ($skill->description) {
            $this->line("DESCRIPTION");
            $this->line(trim($skill->description));
            $this->newLine();
        }

        if ($skill->instructions) {
            $this->line("INSTRUCTIONS");
            $this->line(trim($skill->instructions));
            $this->newLine();
        }

        if ($skill->checklist) {
            $this->line("CHECKLIST");
            $this->line(trim($skill->checklist));
            $this->newLine();
        }

        if ($skill->examples) {
            $this->line("EXAMPLES");
            $this->line(trim($skill->examples));
            $this->newLine();
        }

        if (! empty($skill->tags)) {
            $this->line("TAGS: " . implode(', ', $skill->tags));
        }

        return self::SUCCESS;
    }
}
