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
        $this->writeStarterDoc("{$base}/docs", 'retrospective.md', $projectName);

        // 7. Write infrastructure templates (Docker, CI, PR template, branch protection)
        $this->writeInfraTemplates($base, $slug);

        $this->newLine();
        $this->info("Scaffolded: {$base}");
        $this->line("  docs/        → PRD, tech-spec, design-brief, runbook, retrospective");
        $this->line("  deliverables/→ role subfolders (frontend/, backend/, design/, qa/, ...)");
        $this->line("  assets/      → images, logos, exports");
        $this->line("  scripts/     → deployment, migration scripts");
        $this->line("  infra/       → Dockerfile, docker-compose.yml, CI workflow, PR template");
        $this->newLine();
        $this->line("Project URL: https://ai-sh.test/admin/projects/{$project->id}");

        return self::SUCCESS;
    }

    /**
     * Copy canonical Docker / CI / PR-template files into the project folder.
     * These live under <project>/infra/ and the agent moves them into <project>/repo/
     * once the repo is cloned. This way the templates are versioned with the
     * project folder, not lost if the repo is recloned.
     */
    protected function writeInfraTemplates(string $base, string $slug): void
    {
        $infra = "{$base}/infra";
        if (! File::exists($infra)) {
            File::makeDirectory($infra, 0755, true);
        }

        $templates = base_path('../Templates');
        $template = $this->option('template') ?: 'nextjs';

        // Choose Dockerfile by template
        $dockerfile = match ($template) {
            'laravel'      => "{$templates}/Dockerfile.laravel",
            'react-native' => null,
            default        => "{$templates}/Dockerfile.nextjs",
        };

        if ($dockerfile && file_exists($dockerfile) && ! file_exists("{$infra}/Dockerfile")) {
            File::copy($dockerfile, "{$infra}/Dockerfile");
        }

        // docker-compose.yml
        if (file_exists("{$templates}/docker-compose.yml") && ! file_exists("{$infra}/docker-compose.yml")) {
            $compose = file_get_contents("{$templates}/docker-compose.yml");
            $compose = str_replace('${PROJECT_SLUG:-app}', $slug, $compose);
            file_put_contents("{$infra}/docker-compose.yml", $compose);
        }

        // .dockerignore
        if (file_exists("{$templates}/.dockerignore") && ! file_exists("{$infra}/.dockerignore")) {
            File::copy("{$templates}/.dockerignore", "{$infra}/.dockerignore");
        }

        // .env.example
        if (! file_exists("{$infra}/.env.example")) {
            file_put_contents("{$infra}/.env.example", $this->buildEnvExample($slug, $template));
        }

        // GitHub workflow + PR template
        $github = "{$infra}/.github";
        if (! File::exists($github)) {
            File::makeDirectory("{$github}/workflows", 0755, true);
        }

        $ciSrc = "{$templates}/github-workflows/ci.{$template}.yml";
        if (! file_exists($ciSrc)) {
            $ciSrc = "{$templates}/github-workflows/ci.nextjs.yml";
        }
        if (file_exists($ciSrc) && ! file_exists("{$github}/workflows/ci.yml")) {
            File::copy($ciSrc, "{$github}/workflows/ci.yml");
        }

        if (file_exists("{$templates}/github-pr-template.md") && ! file_exists("{$github}/PULL_REQUEST_TEMPLATE.md")) {
            File::copy("{$templates}/github-pr-template.md", "{$github}/PULL_REQUEST_TEMPLATE.md");
        }

        if (file_exists("{$templates}/branch-protection.json") && ! file_exists("{$github}/branch-protection.json")) {
            File::copy("{$templates}/branch-protection.json", "{$github}/branch-protection.json");
        }

        // README inside infra explaining what to do
        file_put_contents("{$infra}/README.md", $this->buildInfraReadme($slug, $template));
    }

    protected function buildEnvExample(string $slug, string $template): string
    {
        $base = "PROJECT_SLUG={$slug}\n";
        if ($template === 'laravel') {
            return $base . <<<ENV
APP_NAME={$slug}
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE={$slug}
DB_USERNAME={$slug}
DB_PASSWORD=changeme

REDIS_HOST=redis
REDIS_PORT=6379
ENV;
        }
        return $base . <<<ENV
NODE_ENV=development
NEXT_PUBLIC_SITE_URL=http://localhost:3000

DATABASE_URL=postgresql://{$slug}:changeme@localhost:5432/{$slug}
REDIS_URL=redis://localhost:6379

POSTGRES_USER={$slug}
POSTGRES_PASSWORD=changeme
POSTGRES_DB={$slug}
APP_PORT=3000
DB_PORT=5432
REDIS_PORT=6379
ENV;
    }

    protected function buildInfraReadme(string $slug, string $template): string
    {
        return <<<MD
# {$slug} — Infrastructure

This folder holds canonical infra files generated by Fahim AI scaffold.
DevOps agents copy these into `<project>/repo/` after the repo is cloned.

## Files

- `Dockerfile` — multi-stage build for {$template}
- `docker-compose.yml` — local stack (app + Postgres + Redis)
- `.dockerignore` — keep build context small
- `.env.example` — required environment variables
- `.github/workflows/ci.yml` — lint + typecheck + build + test on PR
- `.github/PULL_REQUEST_TEMPLATE.md` — every PR must follow this
- `.github/branch-protection.json` — applied via `gh api` to main + develop

## DevOps checklist

1. Copy these files into `<project>/repo/`:
   ```bash
   cp -r infra/* infra/.github repo/
   cp infra/.dockerignore repo/.dockerignore
   ```
2. Update `repo/.env.example` with project-specific vars
3. `cd repo && docker compose up --build` to verify the stack runs locally
4. Apply branch protection (after first push of main + develop):
   ```bash
   REPO=\$(gh repo view --json nameWithOwner -q .nameWithOwner)
   gh api -X PUT "repos/\$REPO/branches/main/protection"    --input .github/branch-protection.json
   gh api -X PUT "repos/\$REPO/branches/develop/protection" --input .github/branch-protection.json
   ```
5. Mark the corresponding task complete via:
   `fahim.complete-task-tool` with summary + deliverables
MD;
    }

    protected function buildReadme(Client $client, Project $project, string $slug): string
    {
        $statusLabel = $project->status?->getLabel() ?? (string) $project->status;
        $typeLabel   = $this->formatTypeLabel($project->type);

        $links = array_filter([
            "- [Dashboard](https://ai-sh.test/admin/projects/{$project->id})",
            "- [Client Record](https://ai-sh.test/admin/clients/{$client->id})",
            $project->repo_url       ? "- [Repository]({$project->repo_url})"       : null,
            $project->staging_url    ? "- [Staging]({$project->staging_url})"       : null,
            $project->production_url ? "- [Production]({$project->production_url})" : null,
        ]);

        $lines = [
            "# {$project->name}",
            '',
            "**Client:** {$client->name} ({$client->industry})",
            "**Project ID:** {$project->id}",
            "**Status:** {$statusLabel}",
            "**Type:** {$typeLabel}",
            '',
            '## Quick Links',
            ...$links,
            '',
            '## Where to Find Documents',
            '',
            'All project documents, screenshots, designs, contracts, and assets',
            'live in **MinIO** (the canonical artifact store).',
            '',
            "- **Dashboard upload:** https://ai-sh.test/admin/projects/{$project->id} → *Documents & Assets* tab",
            "- **MinIO folder:** `fahim-projects/projects/{$slug}/`",
            "- **List via MCP:** `list-assets-tool(id_or_slug: \"{$slug}\")`",
            "- **Get URL via MCP:** `get-asset-url-tool(asset_id: \"...\")`",
            '',
            '> **Rule:** MinIO is the source of truth. This local `Projects/` folder',
            '> is the **workspace** (git repo, Docker, agent scratch). Do NOT store',
            '> deliverables here — upload them via the dashboard or `upload-asset-tool`.',
            '',
            '## Local Folder Structure',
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
