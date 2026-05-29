<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Fetch full intake for a Fahim project by slug or UUID: overview, vision, goals, tech stack, design brief, references, acceptance criteria, MinIO assets, milestones, and repo / staging / production URLs. This is the first call an orchestrator agent should make after seeing a project slug.')]
class GetProjectTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);

        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');

        $project->load(['assets', 'milestones']);

        $payload = [
            'id'                  => $project->id,
            'slug'                => $project->slug,
            'name'                => $project->name,
            'type'                => $project->type,
            'status'              => $project->status?->value,
            'priority'            => $project->priority?->value,
            'agent_status'        => $project->agent_status?->value,
            'current_phase'       => $project->current_phase,
            'current_role'        => $project->current_role,
            'started_at'          => optional($project->started_at)->toIso8601String(),
            'completed_at'        => optional($project->completed_at)->toIso8601String(),
            'budget'              => $project->budget,
            'start_date'          => optional($project->start_date)->toDateString(),
            'deadline'            => optional($project->deadline)->toDateString(),
            'client' => $project->client ? [
                'id'    => $project->client->id,
                'name'  => $project->client->name,
                'slug'  => $project->client->slug ?? null,
                'email' => $project->client->email ?? null,
            ] : null,
            'overview'            => $project->overview,
            'vision'              => $project->vision,
            'target_audience'     => $project->target_audience,
            'goals'               => $project->goals ?? [],
            'success_criteria'    => $project->success_criteria ?? [],
            'constraints'         => $project->constraints ?? [],
            'tech_stack'          => $project->tech_stack ?? [],
            'description'         => $project->description,
            'design_overview'     => $project->design_overview,
            'design_screenshots'  => collect($project->design_screenshots ?? [])
                ->map(fn ($k) => ['key' => $k, 'url' => $disk->url($k)])
                ->values()->all(),
            'references'          => $project->references ?? [],
            'inspiration_links'   => $project->inspiration_links ?? [],
            'docs_links'          => $project->docs_links ?? [],
            'acceptance_criteria' => $project->acceptance_criteria ?? [],
            'repo_url'            => $project->repo_url,
            'staging_url'         => $project->staging_url,
            'production_url'      => $project->production_url,
            'assets' => $project->assets->map(fn ($a) => [
                'id'         => $a->id,
                'kind'       => $a->kind,
                'filename'   => $a->filename,
                'mime_type'  => $a->mime_type,
                'size_bytes' => $a->size_bytes,
                'minio_key'  => $a->minio_key,
                'public_url' => $a->public_url ?: $disk->url($a->minio_key),
                'caption'    => $a->caption,
                'uploaded_by_role' => $a->uploaded_by_role,
                'metadata'   => $a->metadata,
            ])->values()->all(),
            'milestones' => $project->milestones->map(fn ($m) => [
                'id'       => $m->id,
                'title'    => $m->title,
                'status'   => $m->status,
                'due_date' => optional($m->due_date)->toDateString(),
            ])->values()->all(),
            'project_folder' => "Projects/{$project->slug}",
        ];

        return Response::structured($payload);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()
                ->description('Project slug (e.g. polyglot-language-school-website-marketing) or UUID.')
                ->required(),
        ];
    }
}
