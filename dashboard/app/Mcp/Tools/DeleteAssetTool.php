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

#[Description('Delete a MinIO asset for a Fahim project by its project_assets ID or MinIO key. Removes the object from the fahim-projects bucket AND deletes the project_assets row. Use this when an agent uploads the wrong file or when an asset is superseded by a newer version. Returns the deleted asset metadata for audit purposes.')]
class DeleteAssetTool extends Tool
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

        $deletedMeta = [
            'asset_id'         => $asset->id,
            'project_id'       => $asset->project_id,
            'kind'             => $asset->kind,
            'filename'         => $asset->filename,
            'minio_key'        => $asset->minio_key,
            'public_url'       => $asset->public_url,
            'uploaded_by_role' => $asset->uploaded_by_role,
            'created_at'       => optional($asset->created_at)->toIso8601String(),
        ];

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');
        if ($disk->exists($asset->minio_key)) {
            $disk->delete($asset->minio_key);
        }

        $asset->delete();

        return Response::structured([
            'deleted' => true,
            'asset'   => $deletedMeta,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'asset_id'  => $schema->string()->description('UUID of the project_assets row.'),
            'minio_key' => $schema->string()->description('MinIO object key, e.g. projects/polyglot-language-school-website-marketing/ui-ux-designer/home-hero.png.'),
        ];
    }
}
