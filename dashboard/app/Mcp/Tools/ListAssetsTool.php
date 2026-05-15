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
#[Description('List MinIO assets for a Fahim project from the project_assets table. Optionally filter by kind (screenshot, design, logo, wireframe, mockup, social, video, document, generated_image, other) or by uploading role. Returns each asset with its public URL, MinIO key, size, mime type, and metadata. Use this to discover existing assets before generating new ones.')]
class ListAssetsTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $kind = $request->get('kind');
        $role = $request->get('uploaded_by_role');
        $limit = (int) ($request->get('limit') ?? 100);
        if ($limit < 1 || $limit > 500) {
            $limit = 100;
        }

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');

        $query = $project->assets()->getQuery();
        if ($kind) {
            $query->where('kind', (string) $kind);
        }
        if ($role) {
            $query->where('uploaded_by_role', (string) $role);
        }
        $assets = $query->orderByDesc('created_at')->limit($limit)->get();

        $rows = $assets->map(fn ($a) => [
            'id'               => $a->id,
            'kind'             => $a->kind,
            'filename'         => $a->filename,
            'mime_type'        => $a->mime_type,
            'size_bytes'       => $a->size_bytes,
            'minio_key'        => $a->minio_key,
            'public_url'       => $a->public_url ?: $disk->url($a->minio_key),
            'caption'          => $a->caption,
            'uploaded_by_role' => $a->uploaded_by_role,
            'metadata'         => $a->metadata,
            'created_at'       => optional($a->created_at)->toIso8601String(),
        ])->values()->all();

        return Response::structured([
            'project_id' => $project->id,
            'slug'       => $project->slug,
            'filters'    => array_filter([
                'kind'             => $kind,
                'uploaded_by_role' => $role,
                'limit'            => $limit,
            ]),
            'count'      => count($rows),
            'assets'     => $rows,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug'       => $schema->string()->description('Project slug or UUID.')->required(),
            'kind'             => $schema->string()->description('Optional kind filter: screenshot, design, logo, wireframe, mockup, social, video, document, generated_image, other.'),
            'uploaded_by_role' => $schema->string()->description('Optional role filter (e.g. UI-UX-Designer).'),
            'limit'            => $schema->integer()->description('Max rows to return (1-500, default 100).'),
        ];
    }
}
