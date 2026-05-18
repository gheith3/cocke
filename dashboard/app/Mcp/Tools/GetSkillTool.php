<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Skill;
use App\Models\SkillUsage;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Fetch the full recipe for one skill by slug or UUID: instructions (numbered steps), checklist (verify before completing), examples, when_to_use, role, stack, category, priority, version, quality score, tags. When id_or_slug of a project is also passed, this records the fetch into skill_usages and emits a skill_used live-activity event so the dashboard tracks which skills are being applied where. Agents call this after list-skills-tool to load the playbook for their current task.')]
class GetSkillTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $skillIdOrSlug = (string) $request->get('id_or_slug');
        $projectIdOrSlug = $request->get('project');
        $taskId = $request->get('task_id');
        $role = $request->get('role');

        $skill = Skill::with(['stack', 'outcomes'])
            ->where('slug', $skillIdOrSlug)
            ->orWhere(function ($q) use ($skillIdOrSlug) {
                if (preg_match('/^[0-9a-f-]{36}$/i', $skillIdOrSlug)) {
                    $q->where('id', $skillIdOrSlug);
                }
            })
            ->first();

        if (! $skill) {
            return Response::error("Skill not found: {$skillIdOrSlug}");
        }

        // ── Track usage if project context provided ──────────────────
        $project = $projectIdOrSlug ? $this->resolveProject((string) $projectIdOrSlug) : null;

        if ($project) {
            SkillUsage::create([
                'skill_id'    => $skill->id,
                'project_id'  => $project->id,
                'task_id'     => $taskId,
                'role'        => $role,
                'action'      => 'fetched',
                'context'     => ['source' => 'mcp', 'tool' => 'get-skill-tool'],
                'occurred_at' => now(),
            ]);

            // Broadcast a live activity event so ProjectOverviewPage updates.
            // We bypass the EmitActivityTool enum check by calling the
            // broadcaster directly with event_type=skill_used.
            try {
                app(AgentActivityBroadcaster::class)->emit(
                    $project,
                    (string) ($role ?: 'system'),
                    'skill_used',
                    sprintf('%s loaded skill: %s', ($role ?: 'agent'), $skill->name),
                    [
                        'skill_id'   => $skill->id,
                        'skill_slug' => $skill->slug,
                        'category'   => $skill->category,
                        'priority'   => $skill->priority,
                        'task_id'    => $taskId,
                    ]
                );
            } catch (\Throwable $e) {
                // Broadcasting is best-effort — never block the fetch on it.
            }
        }

        $total = $skill->outcomes->count();
        $wins  = $skill->outcomes->where('success', true)->count();

        return Response::structured([
            'id'            => $skill->id,
            'slug'          => $skill->slug,
            'name'          => $skill->name,
            'role'          => $skill->role,
            'stack' => $skill->stack ? [
                'id'   => $skill->stack->id,
                'slug' => $skill->stack->slug,
                'name' => $skill->stack->name,
            ] : null,
            'category'      => $skill->category,
            'priority'      => $skill->priority,
            'version'       => $skill->version,
            'is_active'     => $skill->is_active,
            'when_to_use'   => $skill->when_to_use,
            'description'   => $skill->description,
            'instructions'  => $skill->instructions,
            'checklist'     => $skill->checklist,
            'examples'      => $skill->examples,
            'tags'          => $skill->tags ?? [],
            'metadata'      => $skill->metadata ?? null,
            'quality' => [
                'total_outcomes' => $total,
                'success_count'  => $wins,
                'score'          => $total > 0 ? round($wins / $total, 2) : null,
            ],
            'tracked' => (bool) $project,
            'updated_at'    => optional($skill->updated_at)->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Skill slug (e.g. flutter-add-screen-with-riverpod) or UUID.')
                ->required(),
            'project' => $schema->string()
                ->description('OPTIONAL project slug or UUID. When provided, the fetch is recorded in skill_usages and a skill_used activity event is broadcast to the live dashboard feed. Strongly recommended — without it, usage is untraceable.'),
            'task_id' => $schema->string()
                ->description('OPTIONAL task UUID this skill is being loaded for. Joins skill usage to task quality.'),
            'role' => $schema->string()
                ->description('OPTIONAL role loading the skill (e.g. Backend-Developer). Defaults to "system" in the activity feed if omitted.'),
        ];
    }
}
