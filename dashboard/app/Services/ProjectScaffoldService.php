<?php

namespace App\Services;

use App\Models\InfrastructureComponent;
use App\Models\Project;
use App\Models\Stack;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Scaffolds a project folder by CLONING template repos for each assigned stack.
 *
 * Each stack MUST have a template_repo_url. The service:
 *   1. Clones the repo into the project folder (respecting repo_subpath)
 *   2. Removes the .git folder (so it's a clean project, not a submodule)
 *   3. Writes a unified .env.example with all stack + infra env vars
 *   4. Writes docker-compose.yml with all managed infrastructure services
 *   5. Writes docs/stack.md summary
 *
 * The cloned repo's own README/AGENTS.md guides the agent for customization.
 */
class ProjectScaffoldService
{
    public function __construct(
        private readonly Filesystem $fs,
        private readonly AgentActivityBroadcaster $broadcaster,
    ) {}

    /**
     * Scaffold the entire project folder.
     */
    public function scaffold(Project $project): array
    {
        $base = base_path("../Projects/{$project->slug}");
        $this->fs->ensureDirectoryExists($base);

        $report = [
            'project_id'     => $project->id,
            'slug'           => $project->slug,
            'base_path'      => $base,
            'stacks'         => [],
            'infrastructure' => [],
            'files_created'  => [],
            'warnings'       => [],
        ];

        // ── 1. Clone each stack template repo ────────────────────────
        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack?->is_active) {
                $report['warnings'][] = "Stack {$assignment->stack_id} is inactive — skipped.";
                continue;
            }

            if (! $stack->template_repo_url) {
                $report['warnings'][] = "Stack {$stack->name} has no template_repo_url — skipped.";
                continue;
            }

            $componentName = $assignment->component_name;
            $role          = $assignment->component_role;
            $subpath       = $assignment->repo_subpath;

            $componentDir = $subpath
                ? "{$base}/{$subpath}"
                : $base;

            // Prevent overwriting existing directory
            if (File::isDirectory($componentDir) && count(File::files($componentDir)) > 0) {
                $report['warnings'][] = "Directory {$componentDir} already exists and is not empty — skipped cloning {$stack->name}.";
                continue;
            }

            $this->fs->ensureDirectoryExists(dirname($componentDir));

            // Clone
            $cloneResult = $this->cloneRepo(
                $stack->template_repo_url,
                $stack->template_repo_branch ?? 'main',
                $stack->template_repo_subpath,
                $componentDir
            );

            if (! $cloneResult['success']) {
                $report['warnings'][] = "Failed to clone {$stack->name}: {$cloneResult['error']}";
                continue;
            }

            // Remove .git so it's a fresh project, not a submodule
            if (File::isDirectory("{$componentDir}/.git")) {
                File::deleteDirectory("{$componentDir}/.git");
            }

            $report['stacks'][] = [
                'stack_id'       => $stack->id,
                'stack_name'     => $stack->name,
                'component_role' => $role,
                'component_name' => $componentName,
                'component_dir'  => $componentDir,
                'repo_url'       => $stack->template_repo_url,
                'branch'         => $stack->template_repo_branch ?? 'main',
                'cloned_at'      => now()->toDateTimeString(),
            ];

            $report['files_created'][] = $componentDir;
        }

        // ── 2. Scaffold docker-compose.yml ───────────────────────────
        $composePath = $this->writeDockerCompose($project, $base);
        if ($composePath) {
            $report['files_created'][] = $composePath;
        }

        // ── 3. Write unified .env.example ────────────────────────────
        $unifiedEnvPath = $this->writeUnifiedEnvExample($project, $base);
        if ($unifiedEnvPath) {
            $report['files_created'][] = $unifiedEnvPath;
        }

        // ── 4. Write project stack summary doc ───────────────────────
        $summaryPath = $this->writeStackSummary($project, $base);
        if ($summaryPath) {
            $report['files_created'][] = $summaryPath;
        }

        // ── 5. Emit activity ─────────────────────────────────────────
        $this->broadcaster->chat(
            $project,
            'DevOps-Engineer',
            "Project scaffolded: {$project->name} — " . count($report['stacks']) . ' stack(s) cloned, ' . count($report['infrastructure']) . ' infra component(s)'
        );

        return $report;
    }

    /**
     * Clone a template repo. Supports subpath extraction for monorepos.
     */
    private function cloneRepo(string $url, string $branch, ?string $subpath, string $dest): array
    {
        // Use a temp dir on the SAME drive as dest (Windows can't rename across drives)
        $tmpDir = dirname($dest) . '/.fahim-scaffold-tmp-' . uniqid();

        $cmd = sprintf(
            'git clone --depth 1 --branch %s %s %s 2>&1',
            escapeshellarg($branch),
            escapeshellarg($url),
            escapeshellarg($tmpDir)
        );

        $output = [];
        $returnCode = 0;
        exec($cmd, $output, $returnCode);

        if ($returnCode !== 0) {
            if (File::isDirectory($tmpDir)) {
                File::deleteDirectory($tmpDir);
            }
            return ['success' => false, 'error' => implode("\n", $output)];
        }

        $source = $subpath ? "{$tmpDir}/{$subpath}" : $tmpDir;

        if (! File::isDirectory($source)) {
            File::deleteDirectory($tmpDir);
            return ['success' => false, 'error' => "Subpath '{$subpath}' not found in cloned repo."];
        }

        // Ensure dest exists
        $this->fs->ensureDirectoryExists($dest);

        // Copy contents (more reliable than rename across mounts / nested paths)
        File::copyDirectory($source, $dest);

        // Clean up temp
        File::deleteDirectory($tmpDir);

        return ['success' => true, 'error' => null];
    }

    // ── docker-compose.yml ─────────────────────────────────────────

    private function writeDockerCompose(Project $project, string $base): ?string
    {
        $services = [];
        $volumes = [];
        $networks = ['default' => ['name' => 'fahim-network']];

        // ── Stack services (from cloned repos, assume they have Dockerfile) ──
        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack?->is_active) continue;

            $svcName = Str::slug($assignment->component_name);
            $context = $assignment->repo_subpath ?? '.';
            $dockerfile = "Dockerfile.{$stack->slug}";

            // Check if cloned repo has a Dockerfile
            $componentDir = $assignment->repo_subpath
                ? "{$base}/{$assignment->repo_subpath}"
                : $base;
            $hasDockerfile = File::exists("{$componentDir}/Dockerfile");

            if ($hasDockerfile) {
                $services[$svcName] = [
                    'build' => [
                        'context' => "./{$context}",
                        'dockerfile' => 'Dockerfile',
                    ],
                    'container_name' => "{$project->slug}-{$svcName}",
                    'ports' => collect($stack->default_ports ?? [])->map(fn ($p) => "{$p['port']}:{$p['port']}")->all(),
                    'volumes' => ["./{$context}:/app"],
                    'depends_on' => [],
                ];
            }
        }

        // ── Infrastructure services ──
        foreach ($project->projectInfrastructure as $assignment) {
            $comp = $assignment->infrastructureComponent;
            if (! $comp?->is_active || ! $assignment->is_managed) continue;

            $svcName = $assignment->alias ?? Str::slug($comp->name);
            $composeTpl = $comp->compose_template ?? [];

            $serviceDef = [
                'image' => $comp->docker_image,
                'container_name' => "{$project->slug}-{$svcName}",
                'restart' => 'unless-stopped',
            ];

            if (! empty($comp->default_ports)) {
                $serviceDef['ports'] = collect($comp->default_ports)->map(fn ($p) => "{$p['port']}:{$p['port']}")->all();
            }

            if (! empty($comp->default_env_vars)) {
                $serviceDef['environment'] = collect($comp->default_env_vars)->map(fn ($v) => "{$v['name']}={$v['default']}")->all();
            }

            if (! empty($comp->default_volumes)) {
                $serviceDef['volumes'] = $comp->default_volumes;
                foreach ($comp->default_volumes as $vol) {
                    if (str_contains($vol, ':')) {
                        $volName = explode(':', $vol)[0];
                        $volumes[$volName] = ['driver' => 'local'];
                    }
                }
            }

            if (! empty($composeTpl['healthcheck'])) {
                $serviceDef['healthcheck'] = $composeTpl['healthcheck'];
            }

            if (! empty($composeTpl['command'])) {
                $serviceDef['command'] = $composeTpl['command'];
            }

            $services[$svcName] = $serviceDef;
        }

        if (empty($services)) {
            return null;
        }

        // Wire depends_on for app services pointing at db/cache/storage
        foreach ($services as $svcName => &$svc) {
            if (isset($svc['build'])) {
                $svc['depends_on'] = array_keys(array_filter($services, fn ($s) => ! isset($s['build'])));
            }
        }

        $compose = [
            'version'  => '3.9',
            'services' => $services,
            'volumes'  => $volumes,
            'networks' => $networks,
        ];

        $yaml = $this->toYaml($compose);
        $dest = "{$base}/infra/docker-compose.yml";
        $this->fs->ensureDirectoryExists(dirname($dest));
        File::put($dest, $yaml);
        return $dest;
    }

    // ── Unified .env.example ───────────────────────────────────────

    private function writeUnifiedEnvExample(Project $project, string $base): ?string
    {
        $lines = ["# {$project->name}", '# Unified environment variables', ''];

        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack) continue;

            $lines[] = "# === {$stack->name} ({$assignment->component_name}) ===";
            foreach ($stack->default_env_vars ?? [] as $var) {
                $name = $var['name'] ?? '';
                $default = $var['default'] ?? '';
                $desc = $var['description'] ?? '';
                if ($desc) $lines[] = "# {$desc}";
                $lines[] = "{$name}={$default}";
            }
            $lines[] = '';
        }

        foreach ($project->projectInfrastructure as $assignment) {
            $comp = $assignment->infrastructureComponent;
            if (! $comp) continue;

            $lines[] = "# === {$comp->name} ===";
            foreach ($comp->default_env_vars ?? [] as $var) {
                $name = $var['name'] ?? '';
                $default = $var['default'] ?? '';
                $desc = $var['description'] ?? '';
                if ($desc) $lines[] = "# {$desc}";
                $lines[] = "{$name}={$default}";
            }
            $lines[] = '';
        }

        $dest = "{$base}/.env.example";
        File::put($dest, implode("\n", $lines));
        return $dest;
    }

    // ── Stack Summary Doc ──────────────────────────────────────────

    private function writeStackSummary(Project $project, string $base): ?string
    {
        $lines = [
            "# {$project->name} — Stack Summary",
            '',
            "Generated: " . now()->toDateTimeString(),
            "Slug: `{$project->slug}`",
            '',
            '## Product Components',
            '',
        ];

        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            $lines[] = "### {$assignment->component_name} ({$assignment->component_role})";
            $lines[] = "- **Stack:** {$stack?->name} ({$stack?->category})";
            $lines[] = "- **Language:** {$stack?->language} | **Framework:** {$stack?->framework}";
            $lines[] = "- **Package Manager:** {$stack?->package_manager}";
            $lines[] = "- **Repo Subpath:** " . ($assignment->repo_subpath ?: '(root)') . '';
            $lines[] = "- **Template Repo:** [{$stack?->template_repo_url}]({$stack?->template_repo_url})";
            $lines[] = "- **Branch:** {$stack?->template_repo_branch}";
            $lines[] = '';
        }

        $lines[] = '## Infrastructure';
        $lines[] = '';

        foreach ($project->projectInfrastructure as $assignment) {
            $comp = $assignment->infrastructureComponent;
            $lines[] = "### {$comp?->name} ({$comp?->category})";
            $lines[] = "- **Alias:** " . ($assignment->alias ?: '—') . '';
            $lines[] = "- **Managed:** " . ($assignment->is_managed ? 'Self-hosted (Docker)' : 'External') . '';
            if (! $assignment->is_managed) {
                $lines[] = "- **Provider:** {$assignment->external_provider}";
            }
            $lines[] = "- **Docker Image:** `{$comp?->docker_image}`";
            $lines[] = '';
        }

        $lines[] = '## Quick Start';
        $lines[] = '';
        $lines[] = '```bash';
        $lines[] = 'cd infra';
        $lines[] = 'docker-compose up -d';
        $lines[] = '```';
        $lines[] = '';

        $dest = "{$base}/docs/stack.md";
        $this->fs->ensureDirectoryExists(dirname($dest));
        File::put($dest, implode("\n", $lines));
        return $dest;
    }

    // ── Simple YAML serializer (no ext-yaml dependency) ────────────

    private function toYaml(array $data, int $indent = 0): string
    {
        $out = [];
        $pad = str_repeat('  ', $indent);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($this->isSequential($value)) {
                    $out[] = "{$pad}{$key}:";
                    foreach ($value as $item) {
                        if (is_array($item)) {
                            $out[] = "{$pad}- " . $this->toYamlInline($item);
                        } else {
                            $out[] = "{$pad}- " . $this->yamlScalar($item);
                        }
                    }
                } else {
                    $out[] = "{$pad}{$key}:";
                    $out[] = $this->toYaml($value, $indent + 1);
                }
            } else {
                $out[] = "{$pad}{$key}: " . $this->yamlScalar($value);
            }
        }

        return implode("\n", $out);
    }

    private function isSequential(array $arr): bool
    {
        return array_keys($arr) === range(0, count($arr) - 1);
    }

    private function toYamlInline(array $data): string
    {
        $parts = [];
        foreach ($data as $k => $v) {
            $parts[] = "{$k}: " . $this->yamlScalar($v);
        }
        return '{' . implode(', ', $parts) . '}';
    }

    private function yamlScalar($value): string
    {
        if (is_bool($value)) return $value ? 'true' : 'false';
        if (is_null($value)) return 'null';
        if (is_numeric($value)) return (string) $value;
        if (str_contains($value, ':') || str_contains($value, '#') || str_contains($value, '{')) {
            return '"' . addcslashes($value, '"') . '"';
        }
        return $value;
    }
}
