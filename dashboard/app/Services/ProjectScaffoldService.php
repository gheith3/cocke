<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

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

    // ── Instructions ───────────────────────────────────────────────

    private function writeInstructions(Project $project, string $base, array &$report): ?string
    {
        $instructions = [];

        foreach ($project->projectStacks as $assignment) {
            $stack = $assignment->stack;
            if (! $stack?->instructions_url) {
                $report['warnings'][] = "Stack {$stack->name} has no instructions_url — agent will have no guide.";
                continue;
            }

            try {
                $response = Http::timeout(15)->withOptions(['verify' => false])->get($stack->instructions_url);
                if (! $response->successful()) {
                    $report['warnings'][] = "Failed to fetch instructions for {$stack->name}: HTTP {$response->status()}";
                    continue;
                }
                $content = $response->body();
            } catch (\Throwable $e) {
                $report['warnings'][] = "Failed to fetch instructions for {$stack->name}: {$e->getMessage()}";
                continue;
            }

            $instructions[] = "# {$stack->name} — Instructions\n\nSource: {$stack->instructions_url}\n\n---\n\n{$content}";
        }

        if (empty($instructions)) {
            return null;
        }

        $dest = "{$base}/docs/use-instructions.md";
        $this->fs->ensureDirectoryExists(dirname($dest));
        File::put($dest, implode("\n\n---\n\n", $instructions));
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

}
