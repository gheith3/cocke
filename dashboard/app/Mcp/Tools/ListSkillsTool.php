<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Skill;
use App\Models\Stack;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Discover the skills (verified recipes) that apply to a role and/or stack and/or project. Pass id_or_slug to auto-derive matching stacks from the project. Pass role to also include role-scoped skills (universal skills are always included). Returns slug + name + role + stack + category + priority + when_to_use so the agent can pick the right recipe — fetch the full body via get-skill-tool.')]
class ListSkillsTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $role      = $request->get('role');
        $stackSlug = $request->get('stack');
        $idOrSlug  = $request->get('id_or_slug');
        $category  = $request->get('category');
        $limit     = (int) ($request->get('limit') ?? 50);

        $stackIds = [];

        // Project-scoped: derive stack IDs from the project's projectStacks
        if ($idOrSlug) {
            $project = $this->resolveProject((string) $idOrSlug);
            if (! $project) {
                return Response::error("Project not found: {$idOrSlug}");
            }
            $project->loadMissing('projectStacks');
            $stackIds = $project->projectStacks->pluck('stack_id')->filter()->unique()->all();
        }

        // Stack arg overrides / supplements
        if ($stackSlug) {
            $stack = Stack::where('slug', $stackSlug)->first() ?? Stack::find($stackSlug);
            if (! $stack) {
                return Response::error("Stack not found: {$stackSlug}");
            }
            $stackIds[] = $stack->id;
            $stackIds = array_values(array_unique($stackIds));
        }

        $query = Skill::query()
            ->with('stack')
            ->active()
            ->forRole($role);

        // Only constrain by stack when a stack or project was specified.
        // Without either, return every skill (universal + every stack).
        if ($idOrSlug || $stackSlug) {
            $query->forStacks($stackIds);
        }

        if ($category) {
            $query->where('category', $category);
        }

        $skills = $query
            ->orderByDesc('priority')
            ->orderBy('name')
            ->limit(max(1, min($limit, 200)))
            ->get();

        $rows = $skills->map(fn (Skill $s) => [
            'slug'        => $s->slug,
            'name'        => $s->name,
            'role'        => $s->role,
            'stack_slug'  => optional($s->stack)->slug,
            'category'    => $s->category,
            'priority'    => $s->priority,
            'version'     => $s->version,
            'when_to_use' => $s->when_to_use,
            'tags'        => $s->tags ?? [],
        ])->values()->all();

        return Response::structured([
            'count'    => count($rows),
            'role'     => $role,
            'stack_ids' => $stackIds,
            'skills'   => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'role' => $schema->string()
                ->description('Role enum value (e.g. Backend-Developer, Mobile-Developer, UI-UX-Designer). Universal skills (role=null on the row) are always included.'),
            'stack' => $schema->string()
                ->description('Stack slug (e.g. flutter-app, laravel-dashboard-api) or stack UUID. Universal skills (stack_id=null) are always included.'),
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID. When given, the project\'s assigned stacks are used as the stack filter. Combine with role to load exactly what the receiving agent needs.'),
            'category' => $schema->string()
                ->description('Filter by category: crud, auth, api, ui, design, state, routing, forms, testing, performance, security, deployment, git, infra, integration, content, seo, workflow.'),
            'limit' => $schema->integer()
                ->description('Max rows (1-200, default 50).')
                ->default(50),
        ];
    }
}
