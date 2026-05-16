<?php

namespace App\Services;

use App\Models\InfrastructureComponent;
use App\Models\Project;
use App\Models\Stack;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Scaffolds a project folder based on the stacks and infrastructure
 * assigned in the dashboard. Reads stack metadata + instruction files
 * to generate:
 *   - Projects/<slug>/infra/docker-compose.yml
 *   - Projects/<slug>/infra/Dockerfile.*
 *   - Projects/<slug>/.env.example
 *   - Projects/<slug>/.github/workflows/ci.yml
 *   - Projects/<slug>/docs/stack.md (summary of assigned stacks)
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

        // ── 1. Scaffold each stack component ─────────────────────────
        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack?->is_active) {
                $report['warnings'][] = "Stack {$assignment->stack_id} is inactive — skipped.";
                continue;
            }

            $componentName = $assignment->component_name;
            $role          = $assignment->component_role;
            $subpath       = $assignment->repo_subpath;

            $componentDir = $subpath
                ? "{$base}/{$subpath}"
                : $base;

            $this->fs->ensureDirectoryExists($componentDir);

            // Write stack-specific Dockerfile if template exists
            $dockerfilePath = $this->writeDockerfile($stack, $componentDir);

            // Write stack-specific CI if template exists
            $ciPath = $this->writeCIWorkflow($stack, $base);

            // Write .env.example for this stack
            $envPath = $this->writeEnvExample($stack, $assignment, $base);

            $report['stacks'][] = [
                'stack_id'       => $stack->id,
                'stack_name'     => $stack->name,
                'component_role' => $role,
                'component_name' => $componentName,
                'component_dir'  => $componentDir,
                'dockerfile'     => $dockerfilePath,
                'ci_workflow'    => $ciPath,
                'env_example'    => $envPath,
                'instructions'   => $stack->instructions_file,
            ];

            $report['files_created'][] = $componentDir;
            if ($dockerfilePath) $report['files_created'][] = $dockerfilePath;
            if ($ciPath) $report['files_created'][] = $ciPath;
            if ($envPath) $report['files_created'][] = $envPath;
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
            "Project scaffolded: {$project->name} — " . count($report['stacks']) . ' stack(s), ' . count($report['infrastructure']) . ' infra component(s)'
        );

        return $report;
    }

    // ── Dockerfile ─────────────────────────────────────────────────

    private function writeDockerfile(Stack $stack, string $componentDir): ?string
    {
        $template = $stack->dockerfile_template['template'] ?? null;
        if (! $template || ! File::exists(base_path("../{$template}"))) {
            return null;
        }

        $slug = Str::slug($stack->slug);
        $dest = "{$componentDir}/Dockerfile.{$slug}";
        File::copy(base_path("../{$template}"), $dest);
        return $dest;
    }

    // ── CI Workflow ────────────────────────────────────────────────

    private function writeCIWorkflow(Stack $stack, string $base): ?string
    {
        $template = $stack->ci_template['template'] ?? null;
        if (! $template || ! File::exists(base_path("../{$template}"))) {
            return null;
        }

        $this->fs->ensureDirectoryExists("{$base}/.github/workflows");
        $slug = Str::slug($stack->slug);
        $dest = "{$base}/.github/workflows/ci.{$slug}.yml";
        File::copy(base_path("../{$template}"), $dest);
        return $dest;
    }

    // ── Env Example (per-stack) ────────────────────────────────────

    private function writeEnvExample(Stack $stack, $assignment, string $base): ?string
    {
        $vars = $stack->default_env_vars ?? [];
        if (empty($vars)) {
            return null;
        }

        $lines = ["# {$stack->name} — {$assignment->component_name}", ''];
        foreach ($vars as $var) {
            $name = $var['name'] ?? '';
            $default = $var['default'] ?? '';
            $desc = $var['description'] ?? '';
            $required = ($var['required'] ?? true) ? ' (required)' : '';

            if ($desc) {
                $lines[] = "# {$desc}{$required}";
            }
            $lines[] = "{$name}={$default}";
            $lines[] = '';
        }

        $slug = Str::slug($stack->slug);
        $dest = "{$base}/.env.{$slug}.example";
        File::put($dest, implode("\n", $lines));
        return $dest;
    }

    // ── Unified .env.example ───────────────────────────────────────

    private function writeUnifiedEnvExample(Project $project, string $base): ?string
    {
        $lines = ["# {$project->name}", '# Unified environment variables', ''];

        // Stack env vars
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

        // Infrastructure env vars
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

    // ── docker-compose.yml ─────────────────────────────────────────

    private function writeDockerCompose(Project $project, string $base): ?string
    {
        $services = [];
        $volumes = [];
        $networks = ['default' => ['name' => 'fahim-network']];

        // ── Stack services ──
        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack?->is_active) continue;

            $svcName = Str::slug($assignment->component_name);
            $dockerfile = $stack->dockerfile_template['template'] ?? null;
            $context = $assignment->repo_subpath ?? '.';

            if ($dockerfile && File::exists(base_path("../{$dockerfile}"))) {
                $services[$svcName] = [
                    'build' => [
                        'context' => "./{$context}",
                        'dockerfile' => basename($dockerfile),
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
            $lines[] = "- **Instructions:** `{$stack?->instructions_file}`";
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
            $lines[] = "- **Instructions:** `{$comp?->instructions_file}`";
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
