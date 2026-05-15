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

#[Description('Upload a local file (on the agent runner filesystem) to MinIO for a Fahim project. Reads the file directly from disk — preferred over upload-asset-tool for any file larger than ~1MB because it avoids base64-encoding overhead. Writes to fahim-projects/projects/<slug>/<role-slug>/<filename>, creates a project_assets row, broadcasts an asset_uploaded activity event, and returns the public URL. Allowed kinds: screenshot, design, logo, wireframe, mockup, social, video, document, generated_image, other.')]
class UploadAssetFromPathTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $localPath = trim((string) $request->get('local_path'));
        $kind = (string) $request->get('kind');
        $role = (string) $request->get('uploaded_by_role');
        $filename = trim((string) ($request->get('filename') ?? ''));
        $caption = $request->get('caption');
        $mime = $request->get('mime_type');
        $metadata = $request->get('metadata');

        if ($localPath === '') {
            return Response::error('local_path is required.');
        }
        if (! in_array($kind, UploadAssetTool::KINDS, true)) {
            return Response::error("Invalid kind '{$kind}'. Allowed: " . implode(', ', UploadAssetTool::KINDS));
        }
        if (! ProjectGuard::isValidRole($role)) {
            return Response::error("Invalid Fahim role: '{$role}'. Allowed: " . implode(', ', ProjectGuard::ROLES));
        }
        if (! is_file($localPath)) {
            return Response::error("Local file not found or not readable: {$localPath}");
        }

        $bytes = @file_get_contents($localPath);
        if ($bytes === false) {
            return Response::error("Failed to read local file: {$localPath}");
        }

        if ($filename === '') {
            $filename = basename($localPath);
        }

        $safeName = preg_replace('/[^\w.\- ]+/u', '_', $filename) ?: 'asset';
        $safeName = ltrim($safeName, './\\');

        if (! $mime && function_exists('mime_content_type')) {
            $detected = @mime_content_type($localPath);
            if ($detected) {
                $mime = $detected;
            }
        }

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
            'asset_id'         => $asset->id,
            'project_id'       => $project->id,
            'slug'             => $project->slug,
            'kind'             => $kind,
            'filename'         => $safeName,
            'minio_key'        => $key,
            'public_url'       => $publicUrl,
            'size_bytes'       => strlen($bytes),
            'mime_type'        => $mime ?: null,
            'uploaded_by_role' => $role,
            'source_path'      => $localPath,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug'       => $schema->string()->description('Project slug or UUID.')->required(),
            'local_path'       => $schema->string()->description('Absolute path on the agent runner filesystem (e.g. D:\\AI-Work-Framwork\\Software House\\Projects\\polyglot\\repo\\public\\hero.png).')->required(),
            'kind'             => $schema->string()->description('One of: ' . implode(', ', UploadAssetTool::KINDS))->required(),
            'uploaded_by_role' => $schema->string()->description('Fahim role name uploading the asset (e.g. UI-UX-Designer).')->required(),
            'filename'         => $schema->string()->description('Optional override for the stored filename. Defaults to basename(local_path). Sanitized.'),
            'mime_type'        => $schema->string()->description('Optional content type. Auto-detected from the file when omitted.'),
            'caption'          => $schema->string()->description('Optional human-readable caption / description.'),
        ];
    }
}
