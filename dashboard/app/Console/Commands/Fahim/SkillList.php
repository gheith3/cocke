<?php

namespace App\Console\Commands\Fahim;

use App\Models\Skill;
use App\Models\Stack;
use Illuminate\Console\Command;

class SkillList extends Command
{
    protected $signature = 'fahim:skill:list
        {--role= : Filter to skills for a role (matches universal skills too)}
        {--stack= : Filter to skills for a stack slug (matches universal skills too)}
        {--category= : Filter by category}
        {--json : Output as JSON}';

    protected $description = 'List skills available for a role and/or stack. Use this to discover which skills apply to your current task.';

    public function handle(): int
    {
        $role     = $this->option('role');
        $stackArg = $this->option('stack');
        $category = $this->option('category');

        $q = Skill::query()
            ->with('stack')
            ->active()
            ->forRole($role);

        // Only constrain by stack when --stack was explicitly passed.
        // Without it, show every skill regardless of stack scoping.
        if ($stackArg) {
            $stack = Stack::where('slug', $stackArg)->first() ?? Stack::find($stackArg);
            if (! $stack) {
                $this->error("Stack not found: {$stackArg}");
                return self::FAILURE;
            }
            $q->forStacks([$stack->id]);
        }

        if ($category) {
            $q->where('category', $category);
        }

        $skills = $q->orderByDesc('priority')->orderBy('name')->get();

        if ($skills->isEmpty()) {
            $this->warn('No skills match the given filters.');
            return self::SUCCESS;
        }

        if ($this->option('json')) {
            $this->line($skills->map(fn (Skill $s) => [
                'slug'        => $s->slug,
                'name'        => $s->name,
                'role'        => $s->role,
                'stack'       => $s->stack?->slug,
                'category'    => $s->category,
                'priority'    => $s->priority,
                'when_to_use' => $s->when_to_use,
            ])->values()->toJson(JSON_PRETTY_PRINT));
            return self::SUCCESS;
        }

        $rows = $skills->map(fn (Skill $s) => [
            $s->slug,
            $s->role ?: '—',
            $s->stack?->slug ?: '—',
            $s->category,
            $s->priority,
        ])->all();

        $this->table(['slug', 'role', 'stack', 'category', 'pri'], $rows);
        $this->newLine();
        $this->info('Run `php artisan fahim:skill:show <slug>` for the full recipe.');

        return self::SUCCESS;
    }
}
