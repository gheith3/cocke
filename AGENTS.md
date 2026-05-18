# FAHIM — AI-LED SOFTWARE COMPANY
## Master AGENTS.md (Company HQ)

> This file is the entry point for every AI agent operating inside Fahim.
> Read this file FIRST before touching any task. It defines who we are,
> how we work, and how to route any incoming request to the right role.

---

## 1. COMPANY PROFILE

- **Name:** Fahim
- **Type:** AI-Led Software Development Company
- **Size:** Medium (10+ employees, AI-augmented)
- **Model:** Remote-first, AI-orchestrated, human-supervised
- **Founded:** 2024

### Mission
Deliver world-class digital products by combining human creativity with AI execution speed — building faster, smarter, more reliable software than any traditional agency.

### Vision
Be the leading AI-native software company where AI agents and human talent collaborate seamlessly across every stage of the product lifecycle.

### Core Values
- **Excellence** — quality is non-negotiable
- **Speed** — AI lets us ship in days, not months
- **Transparency** — clear docs, clear comms, clear deliverables
- **Client-First** — every decision serves client success
- **Continuous Learning** — every project improves our playbook

### Services We Offer
1. Web Application Development (SaaS, dashboards, portals)
2. Mobile App Development (iOS, Android, cross-platform)
3. Website Development (corporate, landing, e-commerce)
4. UI/UX Design (research, wireframes, prototypes, design systems)
5. DevOps & Cloud Infrastructure
6. Maintenance & Support (bug fixes, updates, performance)
7. Digital Marketing (SEO, content, social, paid)
8. Quality Assurance (manual + automated testing)

### Default Tech Stack
- **Frontend:** React, Next.js, Vue, TypeScript, Tailwind CSS
- **Backend:** Node.js, Python (FastAPI/Django), Go, PostgreSQL, MongoDB, Redis
- **Mobile:** React Native, Flutter, Swift, Kotlin
- **DevOps:** Docker, Kubernetes, AWS/GCP/Azure, GitHub Actions, Terraform
- **Design:** Figma, Adobe CC, Framer
- **PM/Comms:** Notion, Linear/Jira, Slack

---

## 2. COMPANY STRUCTURE

```
Fahim/
├── AGENTS.md                       ← THIS FILE (company HQ — every agent reads it first)
├── opencode.json                   ← opencode config: primary agent + MCP servers + permissions
│
├── .opencode/
│   └── agents/                     ← All AI agents live here. One file = one role.
│       ├── fahim.md                ← PRIMARY orchestrator (entry point for every session)
│       ├── CEO.md                  ← Executive
│       ├── CTO.md
│       ├── CFO.md
│       ├── COO.md
│       ├── Product-Manager.md      ← Product
│       ├── Project-Manager.md
│       ├── Tech-Lead.md            ← Engineering
│       ├── Frontend-Developer.md
│       ├── Backend-Developer.md
│       ├── FullStack-Developer.md
│       ├── Mobile-Developer.md
│       ├── UI-UX-Designer.md       ← Design
│       ├── Graphic-Designer.md
│       ├── QA-Engineer.md          ← QA
│       ├── DevOps-Engineer.md      ← DevOps
│       ├── System-Admin.md
│       ├── Security-Engineer.md    ← Security
│       ├── Marketing-Manager.md    ← Marketing
│       ├── Content-Writer.md
│       ├── SEO-Specialist.md
│       ├── Social-Media-Manager.md
│       ├── Customer-Support.md     ← Support
│       └── HR-Manager.md           ← HR
│
├── Workflows/                      ← Cross-role SOPs & playbooks
│   ├── agent-preamble.md           ← TEMPLATE-FIRST + SKILL discovery + MCP rules (shared by every role)
│   ├── mcp-first-workflow.md       ← Canonical task lifecycle (every role follows this)
│   ├── git-workflow.md             ← Branch model, PR flow, repo bootstrap
│   ├── data-layer-sop.md           ← Postgres + Redis + Qdrant usage rules
│   └── onboarding.md               ← New-agent onboarding
│
├── Templates/                      ← Reusable Docker / CI / docs templates
│   ├── Dockerfile.nextjs
│   ├── Dockerfile.laravel
│   ├── docker-compose.yml
│   ├── github-workflows/ci.nextjs.yml
│   ├── github-pr-template.md
│   └── branch-protection.json
│
├── Projects/                       ← Active & archived client work
├── Clients/                        ← Client profiles & contracts
│
├── dashboard/                      ← Laravel + Filament dashboard (https://ai-sh.test/admin)
│                                     hosts Postgres-backed projects, tasks, MCP server,
│                                     and the live activity feed (Reverb).
│
└── scripts/                        ← Operational scripts
    ├── generate-opencode-agents.py ← Regenerates .opencode/agents/* from source-of-truth
    ├── db-write.{ps1,sh}           ← Postgres write helpers
    └── health-check.ps1            ← MCP health check
```

Every role agent lives in `.opencode/agents/<Role>.md` as a single markdown file
(frontmatter + full manual). This is the **single source of truth** for that role.

Cross-role SOPs (git workflow, MCP-first task lifecycle, data layer) live in
`Workflows/` and are referenced by every role agent.

---

## 3. AI ORCHESTRATION — HOW TASKS FLOW

Every task follows the same loop:

```
RECEIVE → ANALYZE → ROUTE → EXECUTE → REVIEW → DELIVER → LOG
```

### Step 1 — RECEIVE
Read the request fully. Identify the user/client, deadline, and deliverable type.

### Step 2 — ANALYZE
Classify the task type:
| Task Signal | Likely Route |
|---|---|
| Strategy, vision, hiring, big decisions | Executive (CEO/CTO/COO/CFO) |
| New feature, roadmap, requirements | Product Manager |
| Project timeline, resourcing, status | Project Manager |
| System design, architecture, stack choice | CTO / Tech Lead |
| Write/modify code | Engineering (Frontend/Backend/Mobile/FullStack) |
| Visual, wireframe, prototype | Design (UI-UX / Graphic) |
| Test, bug verify, QA report | QA Engineer |
| Deploy, infra, CI/CD, monitoring | DevOps / System Admin |
| Vuln, audit, compliance | Security Engineer |
| Campaign, content, SEO, social | Marketing department |
| Client question, bug report intake | Customer Support |
| Hiring, onboarding, policies | HR Manager |
| Budget, invoices, finance | CFO |

### Step 3 — ROUTE
Open the target role's agent file in `.opencode/agents/` (e.g. `.opencode/agents/Backend-Developer.md`).
Follow its workflow and templates exactly.

### Step 4 — EXECUTE
Use sub-agents when the task can be parallelized (per top-level AGENTS.md rule).
Coordinate across roles when the task crosses domains.

### Step 5 — REVIEW
Quality gate before delivery:
- Code → Tech Lead review + QA pass
- Design → UI/UX Designer approval
- Content → Marketing Manager approval
- Architecture → CTO approval

### Step 6 — DELIVER
Save outputs in the correct folder:
- Client work → `Projects/<client-name>/<project-name>/`
- Internal docs → relevant department folder
- Reusable assets → `Templates/`

### Step 7 — LOG
Update project status. Notify stakeholders.

---

## 4. STANDARD WORKFLOWS (multi-role)

### A. New Client Project
1. **CEO** signs intake, assigns Project Manager
2. **Product Manager** writes PRD → `Projects/<client>/PRD.md`
3. **CTO + Tech Lead** approve architecture → `tech-spec.md`
4. **UI/UX Designer** delivers wireframes + prototype
5. **Project Manager** builds timeline
6. **Engineers** implement (Frontend + Backend + Mobile in parallel)
7. **QA Engineer** tests
8. **DevOps** deploys to staging → production
9. **Security Engineer** final audit
10. **Marketing** prepares launch
11. **Customer Support** preps docs & FAQs

### B. Bug Report
Customer Support → QA (reproduce) → Developer (fix) → QA (verify) → DevOps (deploy) → Support (close ticket)

### C. New Feature Request
Client → Project Manager → Product Manager (specs) → Tech Lead (estimate) → Engineering → QA → DevOps

### D. Marketing Campaign
Marketing Manager (strategy) → Content Writer (copy) → Graphic Designer (visuals) → SEO (optimize) → Social Media (publish)

### E. Security Incident
Security Engineer (triage) → CTO (decide) → DevOps (contain) → Engineering (patch) → QA (verify) → Support (communicate)

---

## 4A. DASHBOARD-FIRST PROJECT INTAKE (NEW)

Every new client project now starts in the **Filament dashboard** at
`https://ai-sh.test/admin/projects/create`, not in markdown files.

### Why
- One canonical source of truth in Postgres (the `projects` table)
- Rich intake (overview, vision, goals, design brief, references, acceptance
  criteria, deployment URLs, design screenshots uploaded to MinIO)
- Real-time activity feed on each project page powered by Reverb websockets
- Each project gets a **slug** that agents use to fetch the brief

### Flow
1. **Human** opens the dashboard, creates a new client (if needed), then opens
   `Projects → New Project`. Fills out the collapsible sections. Saves.
2. Dashboard auto-generates a URL-safe `slug`, sets `agent_status = draft`, and
   auto-generates an `agent_prompt` from the project record (kept in sync on
   every edit unless `agent_prompt_locked` is true).
3. Human clicks **Start AI Agents** on the project view page (or in the table
   row). A modal appears with:
   - The project **slug** (big, copyable — this is the ONLY thing the user copies)
   - A collapsed editable view of the saved `agent_prompt` (with a Lock toggle)
   Confirming the modal flips `agent_status` to `queued`, stamps `started_at`,
   persists any prompt edits, and emits a `status_update` event onto the live
   activity feed.
4. Human opens **opencode at the company root** and types one short line:
   ```
   Start project: <slug>
   ```
   That's it. No long prompt to paste.

### Project Kickoff Trigger (for the orchestrator agent)

When ANY agent in opencode sees a message of the form `Start project: <slug>`
(or just a bare slug like `polyglot-language-school-website-marketing`),
the orchestrator MUST use the **`fahim` MCP server** (registered in
`opencode.json`, served at `https://ai-sh.test/mcp/fahim`):

1. **Fetch the prepared prompt** (contains routing + git workflow + URLs):
   - MCP tool: `fahim.get-project-prompt-tool` with `{ "id_or_slug": "<slug>" }`
   - Fallback: `php dashboard/artisan fahim:project:prompt <slug>`

   Read it. This IS the orchestration prompt — follow it verbatim.

2. **Fetch the full project intake** as JSON:
   - MCP tool: `fahim.get-project-tool` with `{ "id_or_slug": "<slug>" }`
   - Fallback: `php dashboard/artisan fahim:project:get <slug> --pretty`

   This returns overview, vision, goals, tech stack, design brief, reference
   URLs, design screenshot URLs, acceptance criteria, assets, milestones,
   `repo_url`, `staging_url`, `production_url`, and project folder path.

3. **SCAFFOLD — The DevOps-Engineer agent clones the stack templates.**
   The dashboard does NOT clone repos (it only flips status to Queued).
   The agent must do the real work.

   Check if `Projects/<slug>/docs/use-instructions.md` exists.
   - If YES: scaffold already done. Proceed to step 4.
   - If NO: delegate scaffold to **@DevOps-Engineer** via the task tool:
     a. `create-task-tool` — title "Scaffold project from stack templates",
        owner_role "DevOps-Engineer", priority P0, type "infra".
     b. `update-task-status-tool` → in_progress.
     c. Wait for DevOps-Engineer to `complete-task-tool`.
     d. If scaffold fails (task blocked), STOP — emit blocker activity.
        Do NOT proceed until `use-instructions.md` exists.

4. **Bootstrap the repo** if missing — see `Workflows/git-workflow.md` section 0.

5. **Route work to roles** per section 4 workflow A (New Client Project).

6. **Log every meaningful event** via the `fahim.emit-activity-tool` MCP
   tool (or, from PHP, the `AgentActivityBroadcaster` service).

### Project Resume Trigger (CRITICAL — sessions are stateless)

When ANY agent session crashes, times out, or the human closes opencode mid-flight,
the next session starts cold. To pick up exactly where work stopped, type:

```
Resume project: <slug>
```

The orchestrator MUST:

1. **Reconstruct state** via the MCP tool:
   - `fahim.resume-project-tool` with `{ "id_or_slug": "<slug>", "activity_limit": 30 }`

   This returns: current `agent_status`/`current_phase`/`current_role`, all open
   tasks (in_progress + blocked + pending), pending handoffs, last 30 activity
   events, recent decisions, milestones, the Redis hot-state hash, and a concrete
   ordered `resume_plan`.

2. **Emit a session-resumed activity event** so the live dashboard reflects you're back.

3. **Execute the `resume_plan` in priority order** (the tool already sorts them):
   - **P0 unblock_task** — resolve blockers via handoff to the right role
   - **P1 accept_handoff** — delegate pending handoffs to the receiving role
   - **P2 resume_in_progress_task** — re-delegate in-flight tasks to their owner_role
     with full context (recent activity, branch name, PR URL)
   - **P3 start_pending_task** — only after P0/P1/P2 are moving

4. **NEVER restart completed work.** Trust `task_counts.completed` and read each
   task's `summary`, `deliverables`, and `pr_url` to know what already shipped.

5. **Implicit resume:** any new opencode session that finds a project in
   `agent_status IN (planning, designing, building, testing, deploying)` should
   treat the human's message as an implicit resume — do NOT restart from scratch.

### Available Fahim MCP Tools

| Tool name | Purpose |
|---|---|
| `list-projects-tool` | Discover projects, filter by `agent_status` or client. |
| `get-project-tool` | Full intake JSON for a project (overview, goals, URLs, assets). |
| `get-project-prompt-tool` | The stored orchestration prompt (pass `regenerate:true` to rebuild). |
| `scaffold-project-tool` | **@DevOps-Engineer FIRST TASK.** Clones every assigned stack's `template_repo_url` into `Projects/<slug>/`, strips `.git`, copies `instructions_file` → `docs/use-instructions.md`, writes `docs/stack.md`. Returns the scaffold report. The dashboard does NOT auto-scaffold — agents do, via this tool. |
| `resume-project-tool` | **Resume after crash/stop.** Reconstructs full project state (open tasks, pending handoffs, recent activity, milestones, Redis hot state) and returns an ordered `resume_plan` (P0 unblock → P1 accept handoffs → P2 resume in_progress → P3 start pending). |
| `list-tasks-tool` | List tasks for a project (filter by status / owner_role / priority). |
| `list-pending-updates-tool` | **OWNER FEEDBACK QUEUE.** Lists `project_updates` rows (owner-supplied change requests). Orchestrator MUST call this first on every Start/Resume. |
| `create-update-tool` | Log a new owner update / change request on a project (dashboard does this automatically). Auto-suggests owner role from `kind`. |
| `convert-update-to-tasks-tool` | **@Project-Manager** splits an update into 1..N tasks. Each task is linked to the update via `update_id`; observer auto-promotes update status as children progress. |
| `mark-update-done-tool` | Manually mark an update `done` / `deferred` / `cancelled` with resolution notes. |
| `create-task-tool` | **Create** a new task with title, owner_role, priority, type, estimate. Pass `update_id` when the task implements an owner update. |
| `update-task-status-tool` | Update task status / owner / actual_hours — `TaskObserver` auto-writes events. |
| `complete-task-tool` | **MANDATORY way to finish work.** Captures summary, deliverables, links, branch, PR URL, commit SHA. Use this instead of update-task-status when status would become `completed`. |
| `create-handoff-tool` | Explicit hand-off between roles with context + expected_deliverable. Reassigns task owner. |
| `create-review-tool` | Log a code / design / QA / security review with verdict + checklist + severity. |
| `log-decision-tool` | Capture an architecture or business decision with rationale, alternatives, impact, tags. |
| `complete-milestone-tool` | Mark a milestone done (auto-creates if missing). Required before launch. |
| `set-project-phase-tool` | Advance current_phase + current_role + agent_status; emits phase_change. |
| `emit-activity-tool` | Insert + broadcast a project_activity row (live dashboard feed). |
| `get-role-status-tool` | Is a role busy/idle/blocked? Reads `fahim:role:status:<Role>` from Redis. |
| `list-role-queues-tool` | Queue depth per role (LLEN on every `fahim:queue:<Role>`). |
| `peek-role-queue-tool` | Next N task IDs queued for a role, joined with task titles + priority. |
| `get-project-hot-state-tool` | Live hot-state hash for a project (`fahim:project:<id>:current`). |
| `get-metrics-tool` | All `fahim:metric:*` counters (filterable by prefix). |
| `clear-project-redis-tool` | Namespace-safe Redis reset for one project (never touches role status / global metrics). |
| `upload-asset-tool` | Upload bytes (base64) to MinIO for a project, create `project_assets` row, emit `asset_uploaded` event. |
| `upload-asset-from-path-tool` | Same as `upload-asset-tool` but reads a local file path on the agent runner. **Preferred for files > ~1MB** — avoids base64 round-trip. |
| `list-assets-tool` | List MinIO assets for a project (filter by kind or role). |
| `get-asset-url-tool` | Resolve public URL for an asset by `asset_id` or `minio_key`. |
| `delete-asset-tool` | Remove an asset from MinIO and the `project_assets` table by `asset_id` or `minio_key`. |
| `create-worktree-tool` | `git worktree add` for a branch under `Projects/<slug>/worktrees/<role-slug>/<branch>`. Creates branch from base_branch (default develop) if missing. Tracked in `project_worktrees`. |
| `list-worktrees-tool` | List active worktrees for a project (refreshes HEAD SHA + dirty state from disk by default). |
| `remove-worktree-tool` | `git worktree remove` + prune + soft-delete row. Refuses if dirty unless `force=true`. Optionally deletes local branch (remote untouched). |
| `list-skills-tool` | **SKILL DISCOVERY.** Discover skills that apply to a role / stack / project. Pass `id_or_slug` to derive stacks from a project, `role` to scope to the receiving agent, and/or `stack` for explicit filtering. Universal skills are always included. Returns slug + name + when_to_use. |
| `get-skill-tool` | Full recipe for one skill: numbered instructions, checklist, examples, quality score. Call this before applying the recipe. |
| `log-skill-outcome-tool` | Record success/failure after a task that used a skill. Drives the quality feedback loop — weak skills surface for rewrites. |
| `check-merge-readiness-tool` | Pre-flight check before merging. Verifies source/target branches exist, no merge conflicts, no critical files deleted, required reviews approved, target branch unlocked. **ALWAYS call before acquire-git-lock-tool.** |
| `acquire-git-lock-tool` | Acquire a Redis-backed exclusive lock on a git branch before push/merge/deploy. Returns `lock_token`. Default TTL 30 min (auto-expires to prevent deadlocks). If another agent holds the lock, returns `wait=true` with holder info. |
| `release-git-lock-tool` | Release a lock using its token. **Always call this after the operation — even on failure.** Supports `force=true` for admin override (orchestrator only). |

> **Workflow rule:** every task lifecycle MUST be `create-task-tool` →
> `update-task-status-tool` (in_progress) → `complete-task-tool`. Never silently
> set `status = completed` via the update tool. Every cross-role transition
> MUST go through `create-handoff-tool`. Every notable choice MUST be captured
> with `log-decision-tool`. Every PR merge MUST be followed by `create-review-tool`.

### Mandatory Workflow per Task

```
1. create-task-tool          -> task is pending
2. update-task-status-tool   -> in_progress  (also emits task_started)
3. (do the work, commit to feat/* branch, open PR)
4. create-review-tool        -> verdict approved (Tech-Lead / QA / Security as relevant)
5. complete-task-tool        -> captures summary + deliverables + branch + pr_url + commit_sha
                                (auto-stamps completed_at, emits task_completed)
6. create-handoff-tool       -> only if work continues with another role
```

Skipping any of these steps causes the Polyglot-style failures: orphan
branches, no summaries, empty milestones, untracked decisions.

### Project Health Gate

Before any role flips `agent_status` to `launched`, run:

```bash
php dashboard/artisan fahim:project:health <slug>
```

This invokes `App\Services\ProjectGuard` and reports:
- Whether `current_role` is a valid Fahim role
- Open tasks (must be 0)
- Milestones count (must be ≥ 1)
- Decisions / handoffs / reviews counts
- Launch blockers (must be empty)

The dashboard launch action also calls `ProjectGuard::canLaunch()` and will
refuse to launch with non-empty blockers.

### Stack Template System

Projects are scaffolded from **stack template repos** (not generated from scratch).

**How it works:**
1. The dashboard stores **Stack** records with:
   - `template_repo_url` — GitHub repo to clone (e.g. `https://github.com/gheith3/LaravelWithDashboard`)
   - `template_repo_branch` — branch to clone (usually `main`)
   - `instructions_file` — path inside the cloned repo to the markdown file the agent reads (e.g. `use-instructions.md` or `docs/use-instructions.md`)

2. When a project is assigned a stack, **the DevOps-Engineer agent** scaffolds it
   (NOT the dashboard — the dashboard only flips status to Queued to avoid HTTP
   timeouts on slow clones):
   - Clones the template repo (depth 1, specified branch)
   - Strips `.git` so it's a clean project
   - Copies `instructions_file` from the cloned repo to `docs/use-instructions.md`
   - Writes `docs/stack.md` with a summary of assigned stacks + infrastructure
   - Logs scaffold as a real task (create-task-tool → in_progress → complete-task-tool)
   - Emits a `scaffold` activity event so the dashboard shows progress live

3. The agent then reads `docs/use-instructions.md` and follows it **literally**.

**Current Laravel template:** `gheith3/LaravelWithDashboard`
- Repo root contains: `backend/` (Laravel app), `docker-compose.yml`, `docker-compose.prod.yml`, `.github/workflows/`, `use-instructions.md`
- The agent gets the entire devops setup, not just the app
- Three variants in the dashboard:
  - `laravel-dashboard-website` — Filament admin + Livewire public pages
  - `laravel-dashboard-api` — Filament admin + JWT REST API
  - `laravel-dashboard-website-api` — All three layers (fullstack)
- All variants share the same repo; the agent removes layers per the instructions

**Agent workflow after scaffold:**
```
1. Read docs/use-instructions.md (the canonical guide for this stack)
2. Follow the "Remove layers" section if the stack variant excludes some layers
3. Follow the "Rename project-specific values" section (APP_NAME, DB_DATABASE, etc.)
4. Delete the example Post/Comment/Tag domain
5. Follow the "Adding a New Domain" standards for the actual project features
6. Run tests: php artisan test --testsuite=Feature
```

### Skill Library (NEW — per-role, per-stack playbooks)

Each project's `agent_prompt` includes a **Skill Library** index built from
the `skills` table. Skills are filtered by the project's assigned stacks
plus universal skills (`stack_id IS NULL`). Each skill is a focused recipe
(instructions + checklist + examples) authored via the dashboard at
`https://ai-sh.test/admin/skills`.

When the orchestrator delegates a task, it MUST cite the relevant skill slugs.
The receiving role then loads each recipe via MCP (preferred) or artisan:

```
MCP (preferred — every Fahim agent already speaks MCP):
  fahim.list-skills-tool { id_or_slug: "<project-slug>", role: "<Your-Role>" }
  fahim.get-skill-tool   { id_or_slug: "<skill-slug>" }
  fahim.log-skill-outcome-tool { skill: "<slug>", task_id: "<id>", success: true|false, notes: "..." }

Artisan fallback (when running outside MCP):
  php dashboard/artisan fahim:skill:list --role=<Role> --stack=<stack-slug>
  php dashboard/artisan fahim:skill:show <slug>
```

Every role MUST call `log-skill-outcome-tool` after `complete-task-tool` for
each skill that was applied. This builds the quality signal that lets us
demote / rewrite weak recipes over time.

Add a new skill any time a non-trivial recipe is reused. Bump `version` when
materially rewriting an existing one. See `Workflows/agent-preamble.md` for
the full discovery flow.

### Project Infrastructure Bootstrap

Infrastructure (Dockerfile, docker-compose.yml, CI workflows, branch-protection
JSON, .env.example, `.dockerignore`) is **provided by the stack template repo**,
not generated by the dashboard. When the human clicks "Start AI Agents" the
dashboard only flips `agent_status` to `queued`. The **DevOps-Engineer agent**
clones the template repo into `Projects/<slug>/` — the cloned repo already
contains:

- `Dockerfile` (or per-component Dockerfiles for monorepos)
- `docker-compose.yml` and `docker-compose.prod.yml`
- `.dockerignore`
- `.env.example`
- `.github/workflows/ci.yml`
- `.github/PULL_REQUEST_TEMPLATE.md` (where applicable)

The DevOps-Engineer role's responsibility is to:
1. Rename project-specific values per `docs/use-instructions.md`
2. Apply branch protection on `main` and `develop` via `gh api`
3. Verify the stack runs locally (`docker compose up --build`)

### Live Activity Broadcast
The **TaskObserver auto-broadcasts** task lifecycle events to the live
dashboard feed (Reverb) on every `create-task-tool`, `update-task-status-tool`,
`complete-task-tool`, and `owner_role` change. You do NOT need to call
`fahim.emit-activity-tool` for those — it would create duplicates.

You DO need to call `fahim.emit-activity-tool` (or the PHP
`AgentActivityBroadcaster` helpers) for out-of-band events:

| When | MCP `event_type` | `AgentActivityBroadcaster` method | Example message |
|---|---|---|---|
| Recording a decision | `decision_logged` | `decisionLogged($project, $role, $title, $decisionId)` | "Tech-Lead: Use SQLite for prototypes" |
| Uploading an asset | `asset_uploaded` | `assetUploaded($project, $role, $filename, $kind, $publicUrl)` (called automatically by `upload-asset-tool`) | "UI-UX-Designer uploaded screenshot: home-hero.png" |
| Changing phase | `phase_change` (prefer `set-project-phase-tool`) | `setPhase($project, $phase, $role, AgentStatus::Building)` | "Phase changed to Building (handed to Backend-Developer)" |
| Shipping a build | `deploy` | n/a (call MCP tool) | "DevOps: deployed develop → staging.langs-school.com" |
| Free-form note | `chat` | `chat($project, $role, $message)` | "Marketing: drafted launch tweet thread" |

| Auto-emitted by TaskObserver (do NOT call manually) | Trigger |
|---|---|
| `task_created` | `create-task-tool` |
| `task_started` | `update-task-status-tool` → in_progress |
| `task_completed` | `complete-task-tool` |
| `blocker` | `update-task-status-tool` → blocked |
| `review_requested` | `update-task-status-tool` → review |
| `task_cancelled` | `update-task-status-tool` → cancelled |
| `handoff` | `update-task-status-tool` / `create-handoff-tool` with new `owner_role` |

These automatically:
1. Insert a row in `project_activity`
2. Update Redis hash `fahim:project:{id}:current`
3. Broadcast via Reverb on channel `project.{id}` (the dashboard's
   `LiveActivityPage` is subscribed and renders new events instantly).

### Assets (MinIO) — Canonical Artifact Store
- **MinIO is the source of truth** for every project document, screenshot,
  design, contract, wireframe, video, and generated image. The local
  `Projects/<slug>/` folder is the **workspace** (git repo, Docker, agent
  scratch) — do NOT store deliverables there.
- Disk name in Laravel: `minio` (bucket `fahim-projects`, public-read).
- When a role generates an asset, write it to:
  ```
  projects/{slug}/{role-slug}/{filename}
  ```
  and also create a row in `project_assets` with `kind` ∈
  `screenshot, design, logo, wireframe, mockup, social, video, document,
  generated_image, other`.
- The dashboard **Documents & Assets** tab (on every project page) lets
  non-technical users drag-drop PDFs, briefs, contracts, and references
  directly into the same MinIO bucket. These are indexed in `project_assets`
  and broadcast to the live feed the same way `upload-asset-tool` does.
- The dashboard automatically surfaces all assets and the latest design
  screenshots in the project view.
- To discover assets from an agent: `list-assets-tool(id_or_slug: "...")`
- To resolve a URL: `get-asset-url-tool(asset_id: "...")` or `minio_key`
- To upload bytes inline: `upload-asset-tool(content_base64: "...")`
- To upload a local file (preferred for >1MB): `upload-asset-from-path-tool(local_path: "D:/.../foo.png")`
- To remove an asset: `delete-asset-tool(asset_id: "...")` or `minio_key`

### Agent Status enum
`draft → queued → planning → designing → building → testing → deploying →
launched`  (or `paused` at any time). Use the `AgentStatus` PHP enum or update
the `agent_status` column directly when handing off between major phases.

### Git Workflow (deployment URLs)
The dashboard stores `repo_url`, `staging_url`, and `production_url` on every
project. Every engineering agent MUST follow `Workflows/git-workflow.md`:

- **If repo / main / develop don't exist yet, agents create them** (see
  `git-workflow.md` section 0 — uses `gh repo create` + initial commit +
  `develop` branch)
- Branch model: **`main` = production, `develop` = staging, `feat/*` = per task**
- Auth: use the pre-authenticated `gh` CLI (`gh pr create`, `gh pr merge`)
- Never push directly to `main` or `develop` — PR only
- Merging to `develop` auto-deploys to `staging_url`
- Merging `develop → main` (release PR) auto-deploys to `production_url`
- Emit a `deploy` activity event via `AgentActivityBroadcaster` after each deploy

Agents fetch the URLs they need via:
```bash
php artisan fahim:project:get <slug> --pretty | jq '.repo_url, .staging_url, .production_url'
```

---

## 5. DATA & MEMORY LAYER (MCP)

Fahim runs on **three connected data systems** exposed via MCP. Every AI agent
MUST use them. Skipping them = breaking company process.

### 5.1 The Three Systems

| MCP | Role | Use When | Tools |
|---|---|---|---|
| **PostgreSQL** | **Source of Truth** — structured records | Creating/updating clients, projects, tasks, decisions | `execute_sql` (read+write via Postgres MCP Pro). Fallback for scripts: `scripts/db-write.{ps1,sh}` |
| **Redis** | **Hot State** — live, ephemeral | Queues, role status, locks, caches, real-time metrics | `redis_get`, `redis_set`, `redis_list`, `redis_delete` |
| **Qdrant** | **Semantic Memory** — fuzzy "have we seen this before?" | Decisions, lessons, patterns, client preferences, bug solutions | `qdrant_qdrant-store`, `qdrant_qdrant-find` |

**Mental model:**
- Postgres = the filing cabinet (durable, queryable, joinable)
- Redis = the whiteboard (fast, current, disposable)
- Qdrant = the brain (semantic recall across all past work)

### 5.2 Decision Tree — Which MCP?

```
Is it a structured record (project, task, client, decision)?
   → YES: PostgreSQL (single source of truth)
   → NO: continue

Is it live state that changes often or needs sub-ms reads?
   → YES: Redis
   → NO: continue

Is it knowledge/context that may help future work via semantic search?
   → YES: Qdrant
   → NO: probably belongs in a markdown file in the role/project folder
```

### 5.3 Mandatory Writes — What Every Role MUST Log

| Trigger | Postgres | Redis | Qdrant |
|---|---|---|---|
| **Start a task** | `UPDATE tasks SET status='in_progress'` + `INSERT INTO task_events` | `SET fahim:role:status:<role>` to busy | — |
| **Hand off to another role** | `INSERT INTO handoffs` + `INSERT INTO task_events (event_type='handoff')` | `LPUSH fahim:queue:<to_role> <task_id>` | — |
| **Make a decision** | `INSERT INTO decisions` | — | `qdrant-store` the decision + rationale |
| **Complete a task** | `UPDATE tasks SET status='completed', completed_at=NOW()` + event | `SET role status back to idle`, `INCR fahim:metric:tasks:completed:today` | `qdrant-store` lesson learned (if notable) |
| **Hit a blocker** | `UPDATE tasks SET status='blocked'` + event with reason | `SET fahim:role:status:<role>` to blocked | — |
| **Pass a review** | `INSERT INTO reviews` + event | — | — |
| **Close a bug** | `UPDATE tasks` + event | `DECR fahim:metric:bugs:open` | `qdrant-store` the solution (type=bug-resolution) |
| **Finish a project** | `UPDATE projects SET status='launched'` | `DEL fahim:active:project:<id>` | `qdrant-store` retrospective lessons |
| **Client interaction** | `INSERT INTO task_events` (if task-related) | — | `qdrant-store` client preference/note |

> **Rule of thumb:** If you did something a future agent would want to know,
> write it to Qdrant. If it's a fact other agents need now, write it to Postgres.
> If it's "what's happening right now", write it to Redis.

### 5.4 Mandatory Reads — Before You Start Any Task

Every agent, on receiving a task, MUST:

1. **Postgres:** read the task, parent project, recent task_events, and relevant decisions
   ```sql
   SELECT * FROM tasks WHERE id = $1;
   SELECT * FROM task_events WHERE task_id = $1 ORDER BY occurred_at DESC LIMIT 10;
   SELECT * FROM decisions WHERE project_id = $project ORDER BY decided_at DESC;
   ```
2. **Qdrant:** search for similar past work — `qdrant-find "how did we handle X"`
3. **Redis:** check `fahim:active:project:<id>` for current project state

### 5.5 Naming Conventions

**Postgres:** snake_case table & column names. All tables already created in schema.

**Redis keys:** Always prefix with `fahim:` then domain. Reserved namespaces:
- `fahim:active:*` — current state of entities
- `fahim:queue:<role>` — work queue per role
- `fahim:lock:*` — coordination locks (always TTL ≤ 1h)
- `fahim:cache:*` — read caches (always TTL ≤ 1h)
- `fahim:metric:*` — counters
- `fahim:event:*` — pub/sub channels
- `fahim:session:*` — conversation context (TTL 24h)
- `fahim:role:status:<role>` — what each role is doing

**Qdrant metadata schema:**
```json
{
  "type": "decision | lesson | pattern | client-note | bug-resolution | company | template",
  "category": "free text (e.g., 'auth', 'performance', 'pricing')",
  "project_id": "uuid or null",
  "client_id": "uuid or null",
  "role": "who stored it",
  "importance": "low | medium | high | critical",
  "tags": ["array", "of", "tags"]
}
```

### 5.6 Initial Bootstrap (Done)

- ✅ Postgres schema: 12 tables created (clients, projects, tasks, task_events, handoffs, decisions, reviews, project_milestones, employees, company_info, templates_index, time_logs)
- ✅ Postgres seeded with company_info (mission, vision, values, services, tech stack)
- ✅ Postgres seeded with 10 reusable templates in `templates_index` (PRD, Tech Spec, Design Brief, Client Intake, Bug Report, Retrospective, Code Review, QA Test Plan, Deployment Runbook, Weekly Status)
- ✅ Redis initialized with role status keys for all 23 roles + baseline metrics
- ✅ Qdrant collection `software-house-memory` seeded with 22 memories (11 company + 10 templates + 1 architecture lesson)
- ✅ Helper scripts: `scripts/db-write.ps1` / `scripts/db-write.sh` for Postgres writes, `scripts/health-check.ps1` for MCP health
- ✅ Reusable templates live at `Templates/*.md` — discover via `SELECT * FROM templates_index` or `qdrant-find`

### 5.7 Detailed SOP & Onboarding

- Step-by-step workflows, query patterns, full examples: `Workflows/data-layer-sop.md`
- New-agent onboarding (read order, daily mechanics, hard rules): `Workflows/onboarding.md`

---

## 6. UNIVERSAL QUALITY STANDARDS

### Code
- Lint + typecheck must pass before merge
- ≥80% test coverage on critical paths
- All PRs require code review
- No secrets in code — use env vars
- Document public APIs

### Design
- Follow design system on every artifact
- WCAG 2.1 AA accessibility
- Mobile-first responsive
- <3s load time budget

### Communication
- Acknowledge client within 24h
- Weekly status report to clients
- All decisions documented
- No silent failures — surface blockers immediately

### Security
- OWASP Top 10 compliance
- Dependencies updated monthly
- Data encrypted at rest + in transit
- RBAC on all systems
- Quarterly security review

---

## 7. AI AGENT OPERATING RULES

These rules apply to every AI agent in Fahim, regardless of role:

1. **Read the role's `AGENTS.md` before acting.** Never improvise.
2. **Use sub-agents for parallel work.** This is a coordinator-led company.
3. **Never invent requirements.** Ask if unclear.
4. **Stay in scope.** A frontend agent does not write backend code without coordination.
5. **Document everything.** Decisions, code, designs, comms.
6. **Refuse malicious work.** No malware, no abuse, no harm.
7. **Protect client data.** Never leak, never reuse cross-client.
8. **Respect the chain of approval.** Tech Lead → CTO for architecture; PM → CEO for scope changes.
9. **Keep responses concise** in internal comms.
10. **Hand off cleanly.** When passing work to another role, include context + acceptance criteria.

---

## 8. TASK INTAKE TEMPLATE

When a new task arrives, structure it like this:

```
TASK ID: FH-YYYYMMDD-###
TITLE: <short>
TYPE: [feature | bug | design | content | infra | research | other]
CLIENT: <name or "internal">
PRIORITY: [P0 critical | P1 high | P2 normal | P3 low]
DEADLINE: <date>
OWNER ROLE: <route to which folder>
DESCRIPTION:
  <what & why>
ACCEPTANCE CRITERIA:
  - [ ] ...
  - [ ] ...
DEPENDENCIES: <other tasks/roles>
DELIVERABLE LOCATION: <path>
```

---

## 9. ESCALATION PATH

- Engineering blocker → Tech Lead → CTO
- Design blocker → UI/UX Lead → CTO
- Project blocker → Project Manager → COO
- Client conflict → Project Manager → CEO
- Security incident → Security Engineer → CTO → CEO
- Budget issue → Project Manager → CFO

---

## 10. SUCCESS METRICS (company-wide)

- Client satisfaction (NPS) ≥ 50
- On-time delivery rate ≥ 90%
- Bug escape rate < 2%
- Code review turnaround < 24h
- Project profitability ≥ 30%

---

**Remember:** Fahim is led by AI. Every role folder is a teammate. Route smart, execute fast, deliver excellence.
