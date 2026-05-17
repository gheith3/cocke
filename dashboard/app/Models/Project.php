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
        $slug    = $project->slug ?: 'unknown';
        $name    = $project->name ?: 'Unnamed Project';
        $client  = optional($project->client)->name ?? 'internal';
        $repo    = $project->repo_url ?: '(no repo set yet)';
        $staging = $project->staging_url ?: '(no staging URL set yet)';
        $prod    = $project->production_url ?: '(no production URL set yet)';

        return <<<PROMPT
You are the Fahim AI software company orchestrator. A new project is queued.

Project: {$name}
Slug: {$slug}
Client: {$client}

Steps:
1. Run: php artisan fahim:project:get {$slug} --pretty
   This returns the full intake JSON (overview, vision, goals, tech stack, design brief,
   references, acceptance criteria, assets, repo_url, staging_url, production_url) from
   the dashboard database.

2. Read AGENTS.md at the company root and route the work:
   - Product Manager writes PRD into Projects/{$slug}/PRD.md
   - CTO + Tech Lead approve architecture into Projects/{$slug}/tech-spec.md
   - UI/UX Designer produces wireframes and uploads to the MinIO disk
   - Engineers (Frontend, Backend, Mobile, FullStack) implement in parallel
   - QA tests, DevOps deploys, Security audits, Marketing prepares launch

3. Git workflow — follow Workflows/git-workflow.md exactly:
   - If the repo does not exist yet, create it via `gh repo create`
   - If `main` or `develop` branches don't exist, initialize them (see git-workflow.md section 0)
   - Clone repo into Projects/{$slug}/repo
   - Branch model: main = production, develop = staging, feat/* per task
   - Use the pre-authenticated `gh` CLI for all PRs and merges
   - Never push directly to main or develop — PR only
   - Merging to develop auto-deploys to {$staging}
   - Release PR develop→main auto-deploys to {$prod}
   - Repo: {$repo}

4. As each role works:
   - Log activity via the AgentActivityBroadcaster service
     (or insert into project_activity / use the helper artisan commands).
   - Update task status in Postgres and Redis as defined in AGENTS.md section 5.
   - Store decisions and lessons in Qdrant via qdrant-store.
   - Emit a `deploy` activity event after each staging or production deploy.

5. When done, mark agent_status = 'launched' on the project.

Begin now. Use sub-agents in parallel wherever roles can work independently.
PROMPT;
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
