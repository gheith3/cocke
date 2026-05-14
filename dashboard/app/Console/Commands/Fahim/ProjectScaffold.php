<?php

namespace App\Console\Commands\Fahim;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProjectScaffold extends Command
{
    protected $signature = 'fahim:project:scaffold
        {client : Client name or ID}
        {name : Project name}
        {--type=web_app : Project type (web_app, mobile_app, website, etc)}
        {--template=nextjs : Template to use (nextjs, laravel, react-native)}
        {--no-code : Skip code scaffolding; create docs only}';

    protected $description = 'Scaffold a new project folder with canonical structure, docs, and role deliverable folders. Links to Postgres project record.';

    /**
     * Canonical role deliverable folder map.
     * Each role drops artifacts in its own subfolder under deliverables/.
     */
    protected array $roleFolders = [
        'CEO'                  => 'executive',
        'CTO'                  => 'executive',
        'COO'                  => 'executive',
        'CFO'                  => 'executive',
        'Product-Manager'      => 'product',
        'Project-Manager'      => 'project',
        'Tech-Lead'            => 'architecture',
        'Frontend-Developer'   => 'frontend',
        'Backend-Developer'    => 'backend',
        'FullStack-Developer'  => 'fullstack',
        'Mobile-Developer'     => 'mobile',
        'UI-UX-Designer'       => 'design',
        'Graphic-Designer'     => 'design',
        'QA-Engineer'          => 'qa',
        'DevOps-Engineer'      => 'devops',
        'Security-Engineer'    => 'security',
        'Marketing-Manager'    => 'marketing',
        'Content-Writer'       => 'marketing',
        'SEO-Specialist'       => 'marketing',
        'Social-Media-Manager' => 'marketing',
        'Customer-Support'     => 'support',
        'HR-Manager'           => 'hr',
        'System-Admin'         => 'devops',
    ];

    public function handle(): int
    {
        // 1. Resolve client
        $clientInput = $this->argument('client');
        $client = is_numeric($clientInput)
            ? Client::find($clientInput)
            : Client::where('name', $clientInput)->first();

        if (! $client) {
            $this->error("Client not found: {$clientInput}");
            return self::FAILURE;
        }

        // 2. Resolve or create project — accept name, slug, or UUID
        $projectInput = $this->argument('name');
        $project = Project::where('name', $projectInput)
            ->orWhere('slug', $projectInput)
            ->orWhere('id', Str::isUuid($projectInput) ? $projectInput : null)
            ->first();

        if (! $project) {
            $project = Project::create([
                'client_id' => $client->id,
                'name'      => $projectInput,
                'type'      => [$this->option('type')],
                'status'    => 'planning',
            ]);
            $this->info("Created project record: {$project->id}");
        } else {
            $this->info("Using existing project: {$project->id} ({$project->name})");
        }

        $projectName = $project->name;

        // 3. Scaffold filesystem
        $slug = Str::slug($projectName);
        $base = base_path("../Projects/{$slug}");

        if (File::exists($base)) {
            $this->warn("Folder already exists: {$base}");
        } else {
            File::makeDirectory($base, 0755, true);
        }

        $dirs = array_merge(
            ['docs', 'deliverables', 'assets', 'scripts'],
            collect($this->roleFolders)->values()->unique()->map(fn ($f) => "deliverables/{$f}")->toArray(),
        );

        foreach ($dirs as $dir) {
            $path = "{$base}/{$dir}";
            if (! File::exists($path)) {
                File::makeDirectory($path, 0755, true);
            }
        }

        // 4. Write README
        $readme = $this->buildReadme($client, $project, $slug);
        file_put_contents("{$base}/README.md", $readme);

        // 5. Write .fahim.yml (canonical role-folder map for AI agents)
        $yml = $this->buildFahimYaml($project, $slug);
        file_put_contents("{$base}/.fahim.yml", $yml);

        // 6. Write starter docs
        $this->writeStarterDoc("{$base}/docs", 'PRD.md', $projectName);
        $this->writeStarterDoc("{$base}/docs", 'tech-spec.md', $projectName);
        $this->writeStarterDoc("{$base}/docs", 'design-brief.md', $projectName);
        $this->writeStarterDoc("{$base}/docs", 'runbook.md', $projectName);

        $this->newLine();
        $this->info("Scaffolded: {$base}");
        $this->line("  docs/        → PRD, tech-spec, design-brief, runbook");
        $this->line("  deliverables/→ role subfolders (frontend/, backend/, design/, qa/, ...)");
        $this->line("  assets/      → images, logos, exports");
        $this->line("  scripts/     → deployment, migration scripts");
        $this->newLine();
        $this->line("Project URL: https://ai-sh.test/admin/projects/{$project->id}");

        return self::SUCCESS;
    }

    protected function buildReadme(Client $client, Project $project, string $slug): string
    {
        $statusLabel = $project->status?->getLabel() ?? (string) $project->status;
        $typeLabel   = $this->formatTypeLabel($project->type);

        $lines = [
            "# {$project->name}",
            '',
            "**Client:** {$client->name} ({$client->industry})",
            "**Project ID:** {$project->id}",
            "**Status:** {$statusLabel}",
            "**Type:** {$typeLabel}",
            '',
            '## Quick Links',
            "- [Dashboard](https://ai-sh.test/admin/projects/{$project->id})",
            "- [Client Record](https://ai-sh.test/admin/clients/{$client->id})",
            '',
            '## Folder Structure',
            '',
            '```',
            'docs/          — PRD, tech-spec, design-brief, runbook, status',
            'deliverables/  — role-specific output (frontend/, backend/, design/, qa/, ...)',
            'assets/        — images, logos, exports',
            'scripts/       — deployment, migration scripts',
            '```',
            '',
            '## Role Deliverable Map',
            '',
            'Each role drops artifacts in its canonical subfolder under `deliverables/`:',
            '',
        ];

        foreach ($this->roleFolders as $role => $folder) {
            $lines[] = "- `{$role}` → `deliverables/{$folder}/`";
        }

        $lines[] = '';
        $lines[] = '---';
        $lines[] = '*Generated by Fahim AI on ' . now()->toDateTimeString() . '*';

        return implode("\n", $lines);
    }

    protected function formatTypeLabel(mixed $type): string
    {
        if ($type === null || $type === '' || $type === []) {
            return '—';
        }

        $values = is_array($type) ? $type : [$type];

        $labels = array_map(function ($v) {
            if (is_object($v) && method_exists($v, 'getLabel')) {
                return $v->getLabel();
            }
            $str = is_object($v) && property_exists($v, 'value') ? $v->value : (string) $v;
            $enum = \App\Enums\ProjectType::tryFrom($str);
            return $enum?->getLabel() ?? $str;
        }, $values);

        return implode(', ', array_filter($labels, fn ($l) => $l !== ''));
    }

    protected function buildFahimYaml(Project $project, string $slug): string
    {
        $map = collect($this->roleFolders)
            ->map(fn ($folder, $role) => "  {$role}: deliverables/{$folder}")
            ->implode("\n");

        return implode("\n", [
            'project:',
            "  id: {$project->id}",
            "  name: {$project->name}",
            "  slug: {$slug}",
            "  folder: Projects/{$slug}",
            'roles:',
            $map,
        ]);
    }

    protected function writeStarterDoc(string $dir, string $filename, string $projectName): void
    {
        $path = "{$dir}/{$filename}";
        if (file_exists($path)) return;

        $title = str_replace(['.md', '-'], ['', ' '], $filename);
        $content = "# {$projectName} — {$title}\n\n";
        $content .= "_Generated by Fahim AI. Update as the project evolves._\n\n";
        $content .= "## Overview\n\n";
        $content .= "## Sections\n\n";
        $content .= "## Decisions\n\n";
        $content .= "## Notes\n";

        file_put_contents($path, $content);
    }
}
