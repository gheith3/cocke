# Fahim Stack Templates

This folder contains **stack instruction files** that AI agents read when scaffolding a project component.

## How it Works

1. The dashboard defines a **Stack** record (e.g. `Laravel + Filament`) with metadata
   (language, framework, dependencies, env vars, ports, Docker template, CI template).
2. The stack record points to an **instruction file** in this folder
   (e.g. `Templates/LaravelWithFilament.md`).
3. When a project is created with one or more stacks, the orchestrator agent reads
   each stack's instruction file and follows it **literally** to scaffold the project.

## File Naming Convention

| Type | Naming | Example |
|---|---|---|
| Stack instructions | `<StackName>.md` (PascalCase) | `LaravelWithFilament.md`, `NextJs.md`, `Flutter.md` |
| Infrastructure instructions | `<ComponentName>.md` (PascalCase) | `Postgres16.md`, `Redis7.md`, `MinIO.md` |
| Dockerfile templates | `Dockerfile.<slug>` | `Dockerfile.laravel`, `Dockerfile.nextjs` |
| CI workflows | `github-workflows/ci.<slug>.yml` | `ci.laravel.yml`, `ci.nextjs.yml` |
| Compose snippets | `compose-snippets/<slug>.yml` | `compose-snippets/postgres-16.yml` |

## Adding a New Stack

To add a new stack (e.g. **Django**):

1. Open the dashboard → **Configuration → Tech Stacks → Create**
2. Fill in: name, slug, category, language, framework, package manager,
   default dependencies, env vars, ports, and `instructions_file` =
   `Templates/Django.md`
3. Create `Templates/Django.md` following the [Instruction File Format](#instruction-file-format) below
4. Optionally add `Templates/Dockerfile.django` and `Templates/github-workflows/ci.django.yml`
5. Save. The stack is immediately available when creating projects.

## Adding a New Infrastructure Component

Same flow:

1. **Configuration → Infrastructure → Create**
2. Fill in: name, slug, category, version, docker_image, ports, env vars, volumes,
   `instructions_file` = `Templates/<ComponentName>.md`
3. Create the instruction file

## Instruction File Format

Every stack instruction file MUST follow this structure so agents can parse it
reliably:

```markdown
# <Stack Name>

> **Category:** api_with_dashboard | api_backend | web_frontend | mobile_app | ...
> **Language:** PHP / TypeScript / Dart / C# / Python / ...
> **Framework:** <full version, e.g. Laravel 11 + Filament 3>
> **Package Manager:** composer | npm | pub | dotnet | ...

## 1. Prerequisites
- Required system packages (PHP 8.3, Node 20, Flutter SDK, etc.)
- Required global tools

## 2. Bootstrap
The EXACT shell commands to scaffold a new project from zero.
Use placeholders like `<PROJECT_NAME>`, `<SLUG>`, `<DB_NAME>` that the
agent will replace.

```bash
composer create-project laravel/laravel <SLUG>
cd <SLUG>
composer require filament/filament:^3.0
php artisan filament:install --panels
```

## 3. Folder Structure
What the final folder should look like. The agent uses this to verify
scaffolding succeeded.

## 4. Configuration
- `.env` contents (with placeholders)
- Important config files to modify
- Default routes / providers to register

## 5. Docker
Reference the Dockerfile template and any compose service definitions
this stack expects.

## 6. CI/CD
Reference the GitHub Actions workflow template.

## 7. Conventions
Project-specific conventions agents must follow:
- Naming (PascalCase models, camelCase methods, etc.)
- Folder organization
- Where tests go
- Where docs go

## 8. Common Tasks
Recipes for the most common operations:
- "Add a new model + migration + Filament resource"
- "Add a new API endpoint"
- "Add a new background job"

## 9. Testing
How to run tests, what coverage thresholds to enforce.

## 10. Deployment Notes
Anything special about deploying this stack.
```

## Current Templates

See the seeded stacks in `database/seeders/StackSeeder.php`. The first
batch covers:

- **Backend / API+Dashboard:** Laravel + Filament
- **Backend / API only:** .NET Core, FastAPI, NestJS
- **Frontend / Web:** Next.js, Vue + Nuxt
- **Mobile:** Flutter, React Native (Expo)

The first batch of infrastructure covers:

- **Database:** PostgreSQL 16
- **Cache:** Redis 7
- **Storage:** MinIO
- **Mail:** Mailpit
- **Search:** Meilisearch
- **Queue:** RabbitMQ
- **Vector DB:** Qdrant

---

**Maintainer rule:** Whenever an instruction file changes, bump the stack's
`metadata.template_version` in the database so agents know to re-read it
on the next scaffold.
