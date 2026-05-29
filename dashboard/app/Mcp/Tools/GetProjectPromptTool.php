<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Returns the stored orchestration prompt for a Fahim project. Pass regenerate=true to rebuild from current project data instead of returning the saved version. This prompt tells the agent exactly how to route work, follow the git workflow, and emit activity events.')]
class GetProjectPromptTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);

        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $regenerate = (bool) $request->get('regenerate', false);
        $prompt = $regenerate
            ? Project::buildAgentPrompt($project)
            : ($project->agent_prompt ?: Project::buildAgentPrompt($project));

        return Response::text($prompt);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID.')
                ->required(),
            'regenerate' => $schema->boolean()
                ->description('If true, rebuild from current project data instead of using the saved prompt.')
                ->default(false),
        ];
    }
}
