<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillOutcome;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Record the outcome of applying a skill to a task. Use this AFTER complete-task-tool so the dashboard can track which recipes are producing successful work. Pass success=false with notes when a skill led to rework or failed — those signals let us rewrite weak skills. Lightweight, idempotent per (skill, task) pair.')]
class LogSkillOutcomeTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $skillSlug = (string) $request->get('skill');
        $taskId    = $request->get('task_id');
        $projectId = $request->get('project_id');
        $role      = $request->get('role');
        $success   = (bool) ($request->get('success') ?? true);
        $notes     = $request->get('notes');

        $skill = Skill::where('slug', $skillSlug)
            ->orWhere(function ($q) use ($skillSlug) {
                if (preg_match('/^[0-9a-f-]{36}$/i', $skillSlug)) {
                    $q->where('id', $skillSlug);
                }
            })
            ->first();

        if (! $skill) {
            return Response::error("Skill not found: {$skillSlug}");
        }

        // Validate task / project if given, but don't hard-fail on missing —
        // the outcome row still has value as a quality signal.
        $task = $taskId ? Task::find($taskId) : null;
        $project = null;
        if ($projectId) {
            $project = Project::where('slug', $projectId)->first() ?? Project::find($projectId);
        }
        if (! $project && $task) {
            $project = $task->project;
        }

        $outcome = SkillOutcome::updateOrCreate(
            [
                'skill_id' => $skill->id,
                'task_id'  => $task?->id,
            ],
            [
                'project_id' => $project?->id,
                'role'       => $role,
                'success'    => $success,
                'notes'      => $notes,
            ]
        );

        $total = $skill->outcomes()->count();
        $wins  = $skill->outcomes()->where('success', true)->count();

        return Response::structured([
            'outcome_id'    => $outcome->id,
            'skill_slug'    => $skill->slug,
            'success'       => $outcome->success,
            'quality' => [
                'total_outcomes' => $total,
                'success_count'  => $wins,
                'score'          => $total > 0 ? round($wins / $total, 2) : null,
            ],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()
                ->description('Skill slug or UUID (the recipe that was applied).')
                ->required(),
            'task_id' => $schema->string()
                ->description('Task UUID this skill was applied on (optional but strongly recommended — lets us join skill quality to project outcomes).'),
            'project_id' => $schema->string()
                ->description('Project slug or UUID. Auto-derived from task_id if omitted.'),
            'role' => $schema->string()
                ->description('Role that applied the skill (e.g. Backend-Developer).'),
            'success' => $schema->boolean()
                ->description('Did the skill lead to a successful task completion? Default true. Pass false with notes when it failed or required heavy rework.')
                ->default(true),
            'notes' => $schema->string()
                ->description('Optional commentary — especially valuable on failure (why the recipe did not fit, what was missing).'),
        ];
    }
}
