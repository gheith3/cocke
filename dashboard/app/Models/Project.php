<?php

namespace App\Models;

use App\Enums\AgentStatus;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Project extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'client_id',
        'name',
        'slug',
        'type',
        'status',
        'priority',
        'budget',
        'start_date',
        'deadline',
        'tech_stack',
        'description',
        'overview',
        'vision',
        'goals',
        'target_audience',
        'success_criteria',
        'constraints',
        'references',
        'inspiration_links',
        'design_overview',
        'design_screenshots',
        'docs_links',
        'acceptance_criteria',
        'repo_url',
        'staging_url',
        'production_url',
        'agent_status',
        'current_phase',
        'current_role',
        'started_at',
        'completed_at',
        'launch_summary',
        'metrics',
        'retrospective',
        'agent_prompt',
        'agent_prompt_locked',
    ];

    protected function casts(): array
    {
        return [
            'status'              => ProjectStatus::class,
            'priority'            => Priority::class,
            'agent_status'        => AgentStatus::class,
            'type'                => 'array',
            'tech_stack'          => 'array',
            'goals'               => 'array',
            'success_criteria'    => 'array',
            'constraints'         => 'array',
            'references'          => 'array',
            'inspiration_links'   => 'array',
            'design_screenshots'  => 'array',
            'docs_links'          => 'array',
            'acceptance_criteria' => 'array',
            'budget'              => 'decimal:2',
            'start_date'          => 'date',
            'deadline'            => 'date',
            'started_at'          => 'datetime',
            'completed_at'        => 'datetime',
            'created_at'          => 'datetime',
            'updated_at'          => 'datetime',
            'agent_prompt_locked' => 'boolean',
            'metrics'             => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (empty($project->slug)) {
                $project->slug = static::generateUniqueSlug($project->name);
            }
            if (empty($project->agent_status)) {
                $project->agent_status = AgentStatus::Draft;
            }
        });

        static::updating(function (Project $project) {
            if ($project->isDirty('name') && empty($project->slug)) {
                $project->slug = static::generateUniqueSlug($project->name);
            }
        });

        // Auto-regenerate the agent prompt on create + on every save
        // (unless the user has explicitly locked / customized it).
        static::saving(function (Project $project) {
            if ($project->agent_prompt_locked) {
                return;
            }
            // Skip if only the prompt itself changed (manual edit path)
            $onlyPromptChanged = $project->isDirty('agent_prompt')
                && count($project->getDirty()) === 1;
            if ($onlyPromptChanged) {
                return;
            }
            $project->agent_prompt = static::buildAgentPrompt($project);
        });
    }

    /**
     * Canonical prompt builder. Called by the model on save and by the
     * dashboard action if the user wants to manually regenerate.
     */
    public static function buildAgentPrompt(Project $project): string
    {
        $project->loadMissing(['client', 'projectStacks.stack', 'projectInfrastructure.infrastructureComponent']);

        $slug    = $project->slug ?: 'unknown';
        $name    = $project->name ?: 'Unnamed Project';
        $client  = optional($project->client)->name ?? 'internal';
        $repo    = $project->repo_url ?: '(no repo set yet — orchestrator will create it)';
        $staging = $project->staging_url ?: '(no staging URL set yet)';
        $prod    = $project->production_url ?: '(no production URL set yet)';

        // Skill library — matched to this project's stacks
        $skillBlock = self::formatSkillLibrary($project);

        // ── Build sections ─────────────────────────────────────────
        $overview        = trim((string) $project->overview) ?: '(not provided)';
        $vision          = trim((string) $project->vision) ?: '(not provided)';
        $targetAudience  = trim((string) $project->target_audience) ?: '(not provided)';
        $goals           = self::formatList($project->goals);
        $successCriteria = self::formatList($project->success_criteria);
        $constraints     = self::formatList($project->constraints);
        $acceptance      = self::formatList($project->acceptance_criteria);

        // Design brief — FULL TEXT inline, plus screenshots, plus references
        $designOverview  = trim((string) $project->design_overview) ?: '(not provided)';
        $designScreens   = self::formatAssetUrls($project->design_screenshots ?? []);
        $references      = self::formatLinkRepeater($project->references ?? []);
        $inspiration     = self::formatLinkRepeater($project->inspiration_links ?? []);
        $docsLinks       = self::formatLinkRepeater($project->docs_links ?? []);

        // Stack(s) — agents need to know WHICH template they're working in
        $stackLines = [];
        foreach ($project->projectStacks as $ps) {
            $s = $ps->stack;
            if (! $s) continue;
            $stackLines[] = sprintf(
                "  - %s (%s) — %s | repo: %s | instructions: docs/use-instructions.md",
                $ps->component_name ?: $s->name,
                $ps->component_role,
                $s->framework ?: $s->name,
                $s->template_repo_url,
            );
        }
        $stackBlock = empty($stackLines)
            ? '  (no stacks assigned — the dashboard scaffold step probably failed)'
            : implode("\n", $stackLines);

        // Infrastructure
        $infraLines = [];
        foreach ($project->projectInfrastructure as $pi) {
            $c = $pi->infrastructureComponent;
            if (! $c) continue;
            $hosting = $pi->is_managed ? 'self-hosted (Docker)' : ('external: ' . ($pi->external_provider ?: 'unknown'));
            $infraLines[] = sprintf("  - %s (%s) — %s", $c->name, $c->category, $hosting);
        }
        $infraBlock = empty($infraLines) ? '  (none)' : implode("\n", $infraLines);

        return <<<PROMPT
You are the Fahim AI software company orchestrator. A new project is queued.

═══════════════════════════════════════════════════════════════════════════════
PROJECT
═══════════════════════════════════════════════════════════════════════════════
Name:    {$name}
Slug:    {$slug}
Client:  {$client}
Folder:  Projects/{$slug}/   ← THE codebase. Everyone works inside it.
Repo:    {$repo}
Staging: {$staging}
Prod:    {$prod}

═══════════════════════════════════════════════════════════════════════════════
⚠️  TEMPLATE-FIRST RULE — READ BEFORE ANY WORK
═══════════════════════════════════════════════════════════════════════════════

The project folder `Projects/{$slug}/` will be scaffolded by the
DevOps-Engineer agent by CLONING a stack template repo. The cloned files
ARE the starting codebase.

If `Projects/{$slug}/docs/use-instructions.md` does NOT exist yet, the
orchestrator MUST delegate the scaffold task to @DevOps-Engineer FIRST
before any other role touches the codebase.

EVERY role — Designer, Frontend, Backend, FullStack, Mobile, DevOps, QA —
MUST work INSIDE this codebase. This is non-negotiable.

HARD RULES (applies to every role, every stack — Laravel, Flutter, Next.js, etc.):

  1. READ `Projects/{$slug}/docs/use-instructions.md` BEFORE touching anything.
     It tells you the template's conventions: where the design tokens live,
     where components go, what to delete, what to rename.

  2. NEVER delete the template files. They are the starting point.

  3. NEVER create parallel folders like `design/`, `wireframes/`, `mockups/`,
     `prototypes/`, or `html/` that duplicate or replace the codebase.
     Design work = real code:
       - Tailwind/CSS tokens in the template's actual stylesheet file
       - Components in the template's actual component folder
         (Blade/Livewire for Laravel · widgets for Flutter ·
          React/Vue components for Next.js/Vue · etc.)
       - Layouts in the template's actual layout file
       - Reusable UI primitives in the template's actual component library

  4. NEVER produce HTML mockups, Figma files, or "static design previews"
     as standalone deliverables. Implement the design directly in the
     template's component system. Screenshots (PNG) of finished pages
     uploaded to MinIO via `upload-asset-tool` are the design deliverable.

  5. Discover the template's conventions FROM THE FILE STRUCTURE:
     - List `Projects/{$slug}/` to see what was cloned.
     - Read `docs/use-instructions.md` and any `README.md` inside.
     - Then map your work to the existing folders.

  6. If `docs/use-instructions.md` is missing or unclear, STOP. Emit a
     blocker activity event. Do not improvise.

═══════════════════════════════════════════════════════════════════════════════
ASSIGNED STACK(S)
═══════════════════════════════════════════════════════════════════════════════
{$stackBlock}

INFRASTRUCTURE:
{$infraBlock}

═══════════════════════════════════════════════════════════════════════════════
📚 SKILL LIBRARY  (matched to this project's stacks + roles)
═══════════════════════════════════════════════════════════════════════════════

Each skill is a verified recipe. The orchestrator MUST cite relevant skill
slugs when delegating the first task to each role. Sub-agents fetch the full
recipe (instructions + checklist) on demand via:

   php dashboard/artisan fahim:skill:show <slug>

Or list their available skills:

   php dashboard/artisan fahim:skill:list --role=<Role> [--stack=<stack-slug>]

{$skillBlock}

═══════════════════════════════════════════════════════════════════════════════
PROJECT OVERVIEW
═══════════════════════════════════════════════════════════════════════════════
{$overview}

VISION:
{$vision}

TARGET AUDIENCE:
{$targetAudience}

GOALS:
{$goals}

SUCCESS CRITERIA:
{$successCriteria}

CONSTRAINTS:
{$constraints}

ACCEPTANCE CRITERIA:
{$acceptance}

═══════════════════════════════════════════════════════════════════════════════
🎨 DESIGN BRIEF  (canonical — designer MUST implement this exactly)
═══════════════════════════════════════════════════════════════════════════════

DESIGN DIRECTION:
{$designOverview}

DESIGN SCREENSHOTS / REFERENCES (uploaded to project by the owner):
{$designScreens}

REFERENCE SITES:
{$references}

INSPIRATION LINKS:
{$inspiration}

DOCS / SPEC LINKS:
{$docsLinks}

DESIGNER INSTRUCTIONS:
  - Translate the design direction above into REAL code inside the cloned
    template (Tailwind/CSS tokens, component styles, layout files).
  - Reference the screenshot URLs above — they are uploaded to MinIO and
    accessible publicly. Match the aesthetic literally.
  - Discover where the template puts its design tokens by reading
    `docs/use-instructions.md` and listing `Projects/{$slug}/`.
  - Deliver: PR on `feat/design-system` branch containing real code changes.
  - When pages exist, take screenshots and upload via `upload-asset-tool`.

═══════════════════════════════════════════════════════════════════════════════
ORCHESTRATION STEPS
═══════════════════════════════════════════════════════════════════════════════

0. Check owner-feedback inbox FIRST:
     fahim.list-pending-updates-tool { id_or_slug: "{$slug}" }
   If updates exist, route to @Project-Manager who calls
   convert-update-to-tasks-tool before any other work.

1. Fetch full intake JSON for cross-reference:
     fahim.get-project-tool { id_or_slug: "{$slug}" }

2. Verify scaffold exists:
     ls Projects/{$slug}/docs/use-instructions.md
   If missing → STOP, ask human to click "Start AI Agents" in dashboard.

3. Bootstrap repo if missing — see `Workflows/git-workflow.md` section 0.
   (gh repo create + initial commit + develop branch + branch protection)

4. Route work to roles per AGENTS.md section 4 (New Client Project).
   When delegating the FIRST task to any role, include in the description:

     "The codebase is at `Projects/{$slug}/` and was scaffolded from the
      stack template. READ `docs/use-instructions.md` BEFORE coding.
      Work INSIDE this codebase. Do NOT create `design/` or other parallel
      folders. Do NOT delete template files. The design brief is in the
      agent prompt — implement it directly in the template's component
      system, not as standalone HTML/Figma files."

5. Git workflow — `Workflows/git-workflow.md`:
     - main = production, develop = staging, feat/* per task
     - PR only, never push directly to main/develop
     - Merge to develop auto-deploys to {$staging}
     - Release PR develop→main auto-deploys to {$prod}

6. As work progresses:
     - Emit activity: fahim.emit-activity-tool / set-project-phase-tool
     - Track tasks: create-task-tool → update-task-status-tool → complete-task-tool
     - Cross-role transitions: create-handoff-tool
     - Decisions: log-decision-tool + qdrant-store
     - PRs: create-review-tool after merge

7. Before flipping agent_status='launched':
     php dashboard/artisan fahim:project:health {$slug}
   Refuse to launch if blockers exist.

Begin now. Use sub-agents in parallel where roles can work independently.
PROMPT;
    }

    /**
     * Build the per-role skill index for this project's stacks.
     * Skills are filtered to active records matching the project's stacks
     * (plus universal skills with stack_id=null), then grouped by role.
     */
    protected static function formatSkillLibrary(Project $project): string
    {
        $stackIds = $project->projectStacks->pluck('stack_id')->filter()->all();

        $skills = Skill::query()
            ->active()
            ->forStacks($stackIds)
            ->orderByDesc('priority')
            ->orderBy('name')
            ->get();

        if ($skills->isEmpty()) {
            return "  (no skills configured yet — add them via the dashboard's Agent Skills page)";
        }

        // Group: role => collection of skills. Null role goes under "Universal".
        $grouped = $skills->groupBy(fn (Skill $s) => $s->role ?: '__universal__');

        // Order: known canonical roles first, then alphabetic, then Universal last
        $rolePriority = [
            'CEO', 'CTO', 'Product-Manager', 'Project-Manager', 'Tech-Lead',
            'UI-UX-Designer', 'Graphic-Designer',
            'Backend-Developer', 'Frontend-Developer', 'FullStack-Developer', 'Mobile-Developer',
            'QA-Engineer', 'DevOps-Engineer', 'Security-Engineer', 'System-Admin',
            'Marketing-Manager', 'Content-Writer', 'SEO-Specialist', 'Social-Media-Manager',
            'Customer-Support', 'HR-Manager',
        ];
        $sortedKeys = $grouped->keys()->sortBy(function ($key) use ($rolePriority) {
            if ($key === '__universal__') return 999;
            $i = array_search($key, $rolePriority, true);
            return $i === false ? 500 : $i;
        })->all();

        $lines = [];
        foreach ($sortedKeys as $key) {
            $heading = $key === '__universal__' ? 'Universal (any role)' : '@' . $key;
            $lines[] = "### {$heading}";
            foreach ($grouped[$key] as $s) {
                /** @var Skill $s */
                $stackTag = $s->stack_id
                    ? ' · stack=' . (optional($s->stack)->slug ?? substr($s->stack_id, 0, 8))
                    : '';
                $when = trim((string) $s->when_to_use) ?: '(no when_to_use set)';
                $lines[] = sprintf(
                    "  - %s  [p=%d · %s%s]\n      %s",
                    $s->slug,
                    $s->priority,
                    $s->category,
                    $stackTag,
                    $when,
                );
            }
            $lines[] = '';
        }

        return rtrim(implode("\n", $lines));
    }

    /**
     * Format a JSON/array list into bulleted lines.
     */
    protected static function formatList(mixed $items): string
    {
        if (empty($items)) {
            return '  (not provided)';
        }
        if (is_string($items)) {
            $items = json_decode($items, true) ?: [$items];
        }
        if (! is_array($items)) {
            return '  (not provided)';
        }
        return implode("\n", array_map(fn ($v) => '  - ' . (is_array($v) ? json_encode($v) : (string) $v), $items));
    }

    /**
     * Format a repeater of [label, url] entries into bulleted markdown links.
     */
    protected static function formatLinkRepeater(mixed $items): string
    {
        if (empty($items)) {
            return '  (none)';
        }
        if (is_string($items)) {
            $items = json_decode($items, true) ?: [];
        }
        if (! is_array($items)) {
            return '  (none)';
        }
        $lines = [];
        foreach ($items as $row) {
            if (! is_array($row)) continue;
            $label = $row['label'] ?? '(untitled)';
            $url   = $row['url']   ?? '';
            if ($url) {
                $lines[] = "  - {$label}: {$url}";
            }
        }
        return empty($lines) ? '  (none)' : implode("\n", $lines);
    }

    /**
     * Format MinIO asset keys into public URLs.
     */
    protected static function formatAssetUrls(mixed $keys): string
    {
        if (empty($keys)) {
            return '  (none uploaded — owner did not provide visual references)';
        }
        if (is_string($keys)) {
            $keys = json_decode($keys, true) ?: [];
        }
        if (! is_array($keys)) {
            return '  (none)';
        }
        try {
            /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
            $disk = Storage::disk('minio');
            $lines = [];
            foreach ($keys as $key) {
                if (! is_string($key) || $key === '') continue;
                $lines[] = '  - ' . $disk->url($key);
            }
            return empty($lines) ? '  (none)' : implode("\n", $lines);
        } catch (\Throwable $e) {
            return '  (could not resolve URLs: ' . $e->getMessage() . ')';
        }
    }

    public static function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'project';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(ProjectAsset::class);
    }

    public function worktrees(): HasMany
    {
        return $this->hasMany(ProjectWorktree::class);
    }

    public function handoffs(): HasManyThrough
    {
        return $this->hasManyThrough(Handoff::class, Task::class);
    }

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Task::class);
    }

    public function activity(): HasMany
    {
        return $this->hasMany(ProjectActivity::class)->orderBy('occurred_at', 'desc');
    }

    public function projectStacks(): HasMany
    {
        return $this->hasMany(ProjectStack::class)->orderBy('order');
    }

    public function stacks(): BelongsToMany
    {
        return $this->belongsToMany(Stack::class, 'project_stacks')
            ->withPivot('component_role', 'component_name', 'repo_subpath', 'overrides', 'extra_dependencies', 'order')
            ->withTimestamps()
            ->orderBy('project_stacks.order');
    }

    public function projectInfrastructure(): HasMany
    {
        return $this->hasMany(ProjectInfrastructure::class)->orderBy('order');
    }

    public function infrastructureComponents(): BelongsToMany
    {
        return $this->belongsToMany(InfrastructureComponent::class, 'project_infrastructure')
            ->withPivot('alias', 'overrides', 'is_managed', 'external_provider', 'order')
            ->withTimestamps()
            ->orderBy('project_infrastructure.order');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ProjectStatus::active());
    }

    public function scopeAgentActive($query)
    {
        return $query->whereIn('agent_status', AgentStatus::active());
    }

    public function scopeByPriority($query, Priority $priority)
    {
        return $query->where('priority', $priority->value);
    }

    public function scopeBySlug($query, string $slug)
    {
        return $query->where('slug', $slug);
    }
}
