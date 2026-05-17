# MCP-First Workflow — Every Role MUST Follow

> This is the canonical execution loop every Fahim AI agent runs on every task.
> If you skip a step, you cause the failures we saw on the Polyglot project:
> orphan branches, empty milestones, no decisions, no reviews, no summaries.

## 1. On Task Pickup

```
1. Read AGENTS.md at company root + your role's AGENTS.md
2. Call get-project-tool with the slug to load the full intake.
3. Call list-tasks-tool to see all open tasks in your queue
   (filter owner_role = <your role>, status in [pending, in_progress, blocked]).
4. Pick ONE task. Call update-task-status-tool with status='in_progress'.
   The TaskObserver auto-emits `task_started` to the live feed.
```

### ⚠️ FIRST TASK ON A NEW PROJECT — READ THE TEMPLATE INSTRUCTIONS

Every Fahim project is scaffolded from a **stack template repo**. The repo's
own `use-instructions.md` is fetched during scaffold and written to
`Projects/<slug>/docs/use-instructions.md`.

**Before writing any code on the first task for a new project:**

1. **Read `Projects/<slug>/docs/use-instructions.md` end-to-end.**
   If it is missing or empty, STOP. Call `emit-activity-tool` with
   `event_type='blocker'` — the scaffold failed. Do NOT improvise.
2. Follow the **"Remove layers"** section if your stack variant excludes
   some layers (e.g. `laravel-dashboard-api` removes the Website layer).
3. Follow the **"Rename project-specific values"** section — replace all
   placeholders (APP_NAME, DB_DATABASE, project slug, etc.).
4. Follow the **"Adding a New Domain"** standards (or equivalent) when
   implementing real features. Delete example domains first.
5. Run the template's test suite after every meaningful change.

The instructions file is the **single source of truth** for how to use the
template. The dashboard's stack record only tells you which repo to clone;
the repo's own instructions tell you what to do next.

## 2. While Working

```
- Make decisions? -> log-decision-tool (rationale, alternatives, impact, tags)
- Need another role? -> create-handoff-tool (context + expected_deliverable)
- Hit a blocker? -> update-task-status-tool with status='blocked' + blockers text
- Stored an asset? -> emit-activity-tool with event_type='asset_uploaded'
- Made a free-form note for the team? -> emit-activity-tool event_type='chat'
```

## 3. Git Workflow

```
- Branch naming: feat/<task-id>-short-name | fix/<task-id>-... | chore/...
- NEVER push directly to main or develop.
- Open PR against develop using `gh pr create`.
- Wait for CI green + 1 review.
- Merge via `gh pr merge --squash --auto`.
- Capture: branch name, PR URL, merge commit SHA.
```

## 4. Review Gate

```
- Code change? -> create-review-tool kind='code' (Tech-Lead approves)
- Design change? -> create-review-tool kind='design' (UI-UX-Designer approves)
- Major release? -> create-review-tool kind='qa' + kind='security'
- Set verdict='approved' before completing the task.
```

## 5. On Task Completion (MANDATORY)

```
NEVER use update-task-status-tool to set status='completed'.

ALWAYS use complete-task-tool with:
  - task_id            (UUID)
  - summary            (what was done, why, any tradeoffs)
  - deliverables       (array: ["Hero section", "/api/courses", "Stripe webhook"])
  - links              (array: [pr_url, figma_url, staging_preview])
  - branch             (e.g. feat/FH-20260514-001-hero)
  - pr_url             (full GitHub URL)
  - commit_sha         (40-char merge commit SHA)
  - actual_hours       (number)
  - blockers           (optional)

This stamps completed_at via DB trigger and emits `task_completed` to the
live feed. The dashboard shows it instantly.
```

## 6. Handing Off

```
If your work continues with another role:
  -> create-handoff-tool
     from_role: <you>
     to_role: <next role>
     task_id: <if continuing same task> | null
     context: <what's done, what's needed next>
     expected_deliverable: <concrete artifact you expect back>

This reassigns the task owner_role and pushes onto the Redis queue
fahim:queue:<to_role>.
```

## 7. Phase Changes

Only the Project-Manager / Tech-Lead / CTO advances phases:

```
set-project-phase-tool
  phase: planning|design|building|testing|review|deploying|launched
  current_role: <role taking ownership>
  agent_status: queued|planning|designing|building|testing|deploying|launched
```

## 8. Launch Gate

Before flipping agent_status to `launched`, the orchestrator MUST:

```bash
php dashboard/artisan fahim:project:health <slug>
```

This invokes `App\Services\ProjectGuard::summary()` and returns ALL blockers:
- Open tasks (must be 0)
- Milestones (must be ≥ 1, with summary + acceptance_criteria)
- launch_summary on project (must be filled)
- repo_url + at least one of staging_url / production_url

If blockers exist, the launch is refused. Fix them, then retry.

## 9. Memory Layer

| What | Where |
|---|---|
| Structured facts (tasks, decisions, reviews, handoffs, milestones) | **Postgres** (via MCP tools above) |
| Live state (role status, queues, locks, metrics) | **Redis** (set/incr by the MCP tools automatically) |
| Semantic knowledge (lessons, patterns, client preferences) | **Qdrant** (via qdrant-store) |

If a future agent might want to find your work by meaning, store it in Qdrant.
If another agent needs the fact NOW, write to Postgres via an MCP tool.
If it's "what's happening right this minute", it lives in Redis.

## 10. Hard Rules

- ❌ Never set `status='completed'` via `update-task-status-tool`. Use `complete-task-tool`.
- ❌ Never push to `main` or `develop` directly. PR only.
- ❌ Never set `current_role` to a value not in the canonical role list
  (see `App\Services\ProjectGuard::ROLES`).
- ❌ Never flip `agent_status='launched'` while `fahim:project:health` reports blockers.
- ❌ Never silently abandon a task. If you can't finish, mark `blocked` with reason
  and create a handoff to a role that can.
- ✅ Always emit at least one activity event per work session (the dashboard
  is live; silence looks like the agent crashed).
