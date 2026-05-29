<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;

/**
 * Scaffolds a project folder by CLONING template repos for each assigned stack.
 *
 * Each stack MUST have a template_repo_url. The service:
 *   1. Clones the repo into the project folder (respecting repo_subpath)
 *   2. Removes the .git folder (so it's a clean project, not a submodule)
 *   3. Copies instructions from the cloned repo (instructions_file on the stack)
 *   4. Writes docs/stack.md summary
 *
 * Instructions are read from the cloned repo itself — no HTTP fetch needed.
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

        // ── 2. Fetch and write instructions ──────────────────────────
        $instructionsPath = $this->writeInstructions($project, $base, $report);
        if ($instructionsPath) {
            $report['files_created'][] = $instructionsPath;
        }

        // ── 3. Write project stack summary doc ───────────────────────
        $summaryPath = $this->writeStackSummary($project, $base);
        if ($summaryPath) {
            $report['files_created'][] = $summaryPath;
        }

        // ── 4. Emit activity ─────────────────────────────────────────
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

        // Windows / HTTP/2 connection resets are common with GitHub.
        // Force HTTP/1.1 and increase the post buffer to avoid early EOF.
        $cmd = sprintf(
            'git -c http.version=HTTP/1.1 -c http.postBuffer=524288000 clone --depth 1 --branch %s %s %s 2>&1',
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

    // ── Instructions ───────────────────────────────────────────────

    /**
     * Read instructions from each cloned stack repo and aggregate them into
     * `Projects/<slug>/docs/use-instructions.md`.
     *
     * Resolution order for each stack:
     *   1. `stacks.instructions_file` (relative path inside the cloned repo,
     *      e.g. "docs/use-instructions.md" or "use-instructions.md")
     *   2. Auto-discover: try common names at the repo root.
     */
    private function writeInstructions(Project $project, string $base, array &$report): ?string
    {
        $sections = [];

        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack) {
                continue;
            }

            $componentDir = $assignment->repo_subpath
                ? "{$base}/{$assignment->repo_subpath}"
                : $base;

            $resolved = $this->resolveInstructionsFile($componentDir, $stack->instructions_file);

            if (! $resolved) {
                $report['warnings'][] = "No instructions file found for {$stack->name} in {$componentDir} — agent will have no guide.";
                continue;
            }

            $content = File::get($resolved);
            $relative = ltrim(str_replace($componentDir, '', $resolved), '/\\');

            $sections[] = "# {$stack->name} — Instructions\n\nSource: `{$relative}` (from cloned template)\n\n---\n\n{$content}";
        }

        if (empty($sections)) {
            return null;
        }

        $dest = "{$base}/docs/use-instructions.md";
        $this->fs->ensureDirectoryExists(dirname($dest));
        File::put($dest, implode("\n\n---\n\n", $sections));
        return $dest;
    }

    /**
     * Find the instructions file inside a cloned repo.
     * Tries the explicit `instructions_file` first, then common fallbacks.
     */
    private function resolveInstructionsFile(string $componentDir, ?string $explicitPath): ?string
    {
        $candidates = [];

        if ($explicitPath) {
            $candidates[] = $explicitPath;
        }

        // Common fallbacks (case-sensitive on Linux; Windows is forgiving)
        $candidates = array_merge($candidates, [
            'docs/use-instructions.md',
            'use-instructions.md',
            'USE-INSTRUCTIONS.md',
            'AGENTS.md',
            'docs/AGENTS.md',
        ]);

        foreach ($candidates as $rel) {
            $full = $componentDir . '/' . ltrim($rel, '/\\');
            if (File::exists($full) && ! File::isDirectory($full)) {
                return $full;
            }
        }

        return null;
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

}
