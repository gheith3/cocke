<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectAsset;
use App\Services\AgentActivityBroadcaster;
use App\Services\ProjectGuard;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Upload an asset (image, video, document, design, screenshot, etc.) to MinIO for a Fahim project. Writes the bytes to fahim-projects/projects/<slug>/<role-slug>/<filename>, creates a project_assets row, broadcasts an asset_uploaded activity event, and returns the public URL. The caller passes the file as base64-encoded content. Allowed kinds: screenshot, design, logo, wireframe, mockup, social, video, document, generated_image, other.')]
class UploadAssetTool extends Tool
{
    use ResolvesProject;

    public const KINDS = [
        'screenshot', 'design', 'logo', 'wireframe', 'mockup',
        'social', 'video', 'document', 'generated_image', 'other',
    ];

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $filename = trim((string) $request->get('filename'));
        $kind = (string) $request->get('kind');
        $role = (string) $request->get('uploaded_by_role');
        $contentB64 = (string) $request->get('content_base64');
        $caption = $request->get('caption');
        $mime = $request->get('mime_type');
        $metadata = $request->get('metadata');

        if ($filename === '') {
            return Response::error('filename is required.');
        }
        if (! in_array($kind, self::KINDS, true)) {
            return Response::error("Invalid kind '{$kind}'. Allowed: " . implode(', ', self::KINDS));
        }
        if (! ProjectGuard::isValidRole($role)) {
            return Response::error("Invalid Fahim role: '{$role}'. Allowed: " . implode(', ', ProjectGuard::ROLES));
        }
        if ($contentB64 === '') {
            return Response::error('content_base64 is required (base64-encoded file bytes).');
        }

        $bytes = base64_decode($contentB64, true);
        if ($bytes === false) {
            return Response::error('content_base64 is not valid base64.');
        }

        // Sanitize filename
        $safeName = preg_replace('/[^\w.\- ]+/u', '_', $filename) ?: 'asset';
        $safeName = ltrim($safeName, './\\');

        $roleSlug = Str::slug($role);
        $key = "projects/{$project->slug}/{$roleSlug}/{$safeName}";

        /** @var \Illuminate\Contracts\Filesystem\Cloud $disk */
        $disk = Storage::disk('minio');

        $options = [];
        if ($mime) {
            $options['ContentType'] = (string) $mime;
        }

        $disk->put($key, $bytes, $options);

        $publicUrl = $disk->url($key);

        $asset = ProjectAsset::create([
            'project_id'       => $project->id,
            'kind'             => $kind,
            'filename'         => $safeName,
            'mime_type'        => $mime ? (string) $mime : null,
            'size_bytes'       => strlen($bytes),
            'minio_key'        => $key,
            'public_url'       => $publicUrl,
            'caption'          => $caption ? (string) $caption : null,
            'uploaded_by_role' => $role,
            'metadata'         => is_array($metadata) ? $metadata : null,
        ]);

        // If this is a design screenshot, also append to the project's
        // design_screenshots array for the infolist gallery.
        if ($kind === 'screenshot' || $kind === 'design') {
            $existing = $project->design_screenshots ?? [];
            if (! in_array($key, $existing, true)) {
                $existing[] = $key;
                $project->design_screenshots = $existing;
                $project->save();
            }
        }

        app(AgentActivityBroadcaster::class)
            ->assetUploaded($project, $role, $safeName, $kind, $publicUrl);

        return Response::structured([
            'asset_id'   => $asset->id,
            'project_id' => $project->id,
            'slug'       => $project->slug,
            'kind'       => $kind,
            'filename'   => $safeName,
            'minio_key'  => $key,
            'public_url' => $publicUrl,
            'size_bytes' => strlen($bytes),
            'uploaded_by_role' => $role,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug'     => $schema->string()->description('Project slug or UUID.')->required(),
            'filename'       => $schema->string()->description('Final filename (e.g. home-hero.png). Will be sanitized.')->required(),
            'kind'           => $schema->string()->description('One of: ' . implode(', ', self::KINDS))->required(),
            'uploaded_by_role' => $schema->string()->description('Fahim role name uploading the asset (e.g. UI-UX-Designer).')->required(),
            'content_base64' => $schema->string()->description('Base64-encoded file bytes. For text/SVG, base64 the UTF-8 bytes.')->required(),
            'mime_type'      => $schema->string()->description('Optional content type (e.g. image/png, image/svg+xml, application/pdf).'),
            'caption'        => $schema->string()->description('Optional human-readable caption / description.'),
        ];
    }
}
