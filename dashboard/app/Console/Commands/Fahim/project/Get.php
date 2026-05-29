<?php

namespace App\Console\Commands\fahim\project;

use App\Models\Project;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('fahim:project:get {idOrSlug : Project UUID or slug} {--pretty : Pretty-print JSON}')]
#[Description('Returns full project intake (overview, vision, design, links, assets) as JSON for AI agents.')]
class Get extends Command
{
    public function handle(): int
    {
        $idOrSlug = (string) $this->argument('idOrSlug');

        $project = Project::query()
            ->with(['client', 'assets', 'milestones'])
            ->where('slug', $idOrSlug)
            ->orWhere(function ($q) use ($idOrSlug) {
                if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $idOrSlug)) {
                    $q->where('id', $idOrSlug);
                }
            })
            ->first();

        if (! $project) {
            $this->error("Project not found: {$idOrSlug}");
            return self::FAILURE;
        }

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');

        $payload = [
            'id'                 => $project->id,
            'slug'               => $project->slug,
            'name'               => $project->name,
            'type'               => $project->type ?? [],
            'status'             => is_object($project->status) ? $project->status->value : $project->status,
            'priority'           => is_object($project->priority) ? $project->priority->value : $project->priority,
            'agent_status'       => is_object($project->agent_status) ? $project->agent_status->value : $project->agent_status,
            'current_phase'      => $project->current_phase,
            'current_role'       => $project->current_role,
            'started_at'         => optional($project->started_at)->toIso8601String(),
            'completed_at'       => optional($project->completed_at)->toIso8601String(),
            'budget'             => $project->budget,
            'start_date'         => optional($project->start_date)->toDateString(),
            'deadline'           => optional($project->deadline)->toDateString(),
            'client' => $project->client ? [
                'id'    => $project->client->id,
                'name'  => $project->client->name,
                'slug'  => $project->client->slug ?? null,
                'email' => $project->client->email ?? null,
            ] : null,
            'overview'           => $project->overview,
            'vision'             => $project->vision,
            'target_audience'    => $project->target_audience,
            'goals'              => $project->goals ?? [],
            'success_criteria'   => $project->success_criteria ?? [],
            'constraints'        => $project->constraints ?? [],
            'tech_stack'         => $project->tech_stack ?? [],
            'description'        => $project->description,
            'design_overview'    => $project->design_overview,
            'design_screenshots' => collect($project->design_screenshots ?? [])
                ->map(fn ($k) => ['key' => $k, 'url' => $disk->url($k)])
                ->values()
                ->all(),
            'references'         => $project->references ?? [],
            'inspiration_links'  => $project->inspiration_links ?? [],
            'docs_links'         => $project->docs_links ?? [],
            'acceptance_criteria' => $project->acceptance_criteria ?? [],
            'repo_url'           => $project->repo_url,
            'staging_url'        => $project->staging_url,
            'production_url'     => $project->production_url,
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
                'id'      => $m->id,
                'title'   => $m->title,
                'status'  => $m->status,
                'due_date' => optional($m->due_date)->toDateString(),
            ])->values()->all(),
            'project_folder' => "Projects/{$project->slug}",
        ];

        $flags = $this->option('pretty') ? JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES : JSON_UNESCAPED_SLASHES;
        $this->line(json_encode($payload, $flags));

        return self::SUCCESS;
    }
}
