<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Services\ProjectScaffoldService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Clone template repos and scaffold the project folder for a given project. Reads the stacks assigned to the project, clones each template_repo_url, copies the instructions_file from inside the cloned repo to docs/use-instructions.md, and writes docs/stack.md. Returns the full scaffold report with cloned stacks, files created, and any warnings.')]
class ScaffoldProjectTool extends Tool
{
    use ResolvesProject;

    public function __construct(
        private readonly ProjectScaffoldService $scaffoldService,
    ) {}

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);

        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $report = $this->scaffoldService->scaffold($project);

        return Response::structured($report);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug or UUID to scaffold.')
                ->required(),
        ];
    }
}
