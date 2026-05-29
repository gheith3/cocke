<?php

namespace App\Mcp\Tools;

use App\Models\ProjectAsset;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Get a public or presigned URL for a MinIO asset by its project_assets ID or MinIO key. Use this when an agent needs to download or reference an asset (e.g. a design screenshot or wireframe) stored in the fahim-projects bucket. Returns the URL and asset metadata.')]
class GetAssetUrlTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $assetId = $request->get('asset_id');
        $minioKey = $request->get('minio_key');

        if (! $assetId && ! $minioKey) {
            return Response::error('Provide either asset_id or minio_key.');
        }

        $asset = null;
        if ($assetId) {
            $asset = ProjectAsset::find($assetId);
        } elseif ($minioKey) {
            $asset = ProjectAsset::where('minio_key', (string) $minioKey)->first();
        }

        if (! $asset) {
            return Response::error('Asset not found.');
        }

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');
        $publicUrl = $asset->public_url ?: $disk->url($asset->minio_key);

        return Response::structured([
            'asset_id'   => $asset->id,
            'project_id' => $asset->project_id,
            'kind'       => $asset->kind,
            'filename'   => $asset->filename,
            'mime_type'  => $asset->mime_type,
            'size_bytes' => $asset->size_bytes,
            'minio_key'  => $asset->minio_key,
            'public_url' => $publicUrl,
            'caption'    => $asset->caption,
            'uploaded_by_role' => $asset->uploaded_by_role,
            'metadata'   => $asset->metadata,
            'created_at' => optional($asset->created_at)->toIso8601String(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'asset_id' => $schema->string()->description('UUID of the project_assets row.'),
            'minio_key' => $schema->string()->description('MinIO object key, e.g. projects/polyglot-language-school-website-marketing/ui-ux-designer/home-hero.png.'),
        ];
    }
}
