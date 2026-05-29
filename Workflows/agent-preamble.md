# Fahim Agent Preamble (canonical)

> Every role agent at Fahim follows this preamble before doing any task.
> Role files reference this file instead of duplicating these rules.

---

## 1. TEMPLATE-FIRST (every project, every stack)

Every Fahim project is scaffolded by **cloning a stack template repo**. The
cloned files at `Projects/<slug>/` ARE the codebase. You work **inside** them.

### Hard rules (apply to every role that touches the codebase)

1. **READ `Projects/<slug>/docs/use-instructions.md` end-to-end** before
   writing a single line of code. It defines the template's conventions:
   where code lives, what to delete, what to rename, what tests to run.

2. **NEVER create `design/`, `wireframes/`, `mockups/`, `prototypes/`,
   `html/`,** or any parallel folder that mirrors the codebase. If you find
   yourself mirroring the codebase, you are doing it wrong — re-read
   `use-instructions.md`.

3. **NEVER delete template files.** They are the codebase. Edit in place.
   (Only delete example domains when the instructions explicitly say so.)

4. **NEVER produce static HTML mockups or "design previews"** as standalone
   deliverables. Implement directly in the template's component system
   (Blade/Livewire for Laravel, widgets for Flutter, components for
   Next.js/Vue, etc.).

5. **Discover the template's structure from the file system.** `ls` the
   project folder and read the README + `use-instructions.md`. Map your
   work to the existing folders.

6. **Run the template's tests** (`php artisan test --testsuite=Feature`,
   `flutter test`, `npm test`, etc.) **after every meaningful change**.

7. **If `docs/use-instructions.md` is missing or empty:** STOP and call
   `emit-activity-tool` with `event_type=blocker`. Do NOT improvise.

On the **FIRST task** for any new project you MUST also:

- Follow the **"Remove layers"** section of `use-instructions.md` if your
  stack variant excludes some layers.
- Follow the **"Rename project-specific values"** section — replace every
  placeholder (APP_NAME, DB_DATABASE, project slug, etc.).
- Follow the **"Adding a New Domain"** section (or equivalent) for the
  real project features. Delete the example domains (Post/Comment/Tag for
  Laravel) ONLY when the instructions say to.

---

## 2. SKILL DISCOVERY (the new shared playbook layer)

Each agent role has a curated set of **skills** — verified recipes for
common tasks, filtered by the project's stack. Use them.

### Find your skills for the current project

Use the **MCP tools** (preferred — every Fahim agent already speaks MCP):

```
fahim.list-skills-tool {
    id_or_slug: "<project-slug>",   // derives stacks from the project automatically
    role:       "<Your-Role>"        // adds your role-scoped skills on top of universals
}

fahim.get-skill-tool {
    id_or_slug: "<skill-slug>"       // returns instructions + checklist + examples + quality
}
```

Artisan fallback (when running outside MCP):

```bash
php dashboard/artisan fahim:skill:list --role=<Your-Role> --stack=<stack-slug>
php dashboard/artisan fahim:skill:show <skill-slug>
```

The canonical project prompt (built by `Project::buildAgentPrompt`) already
includes a per-role skill index. The orchestrator will cite the relevant
skill slugs when delegating your first task. You are expected to:

1. Call `get-skill-tool` for each cited slug BEFORE coding.
2. Apply the instructions literally — skills are version-controlled and
   battle-tested.
3. Tick every item in the skill's checklist before calling
   `complete-task-tool`.
4. **After completing the task,** call `log-skill-outcome-tool` for each
   skill you used (`success=true` on green, `success=false` with notes if
   the recipe needed heavy adaptation). This drives the quality feedback
   loop so weak recipes can be rewritten.
5. If a skill is wrong, outdated, or missing a case, log a decision and
   open a PR against the dashboard (or ping `@Tech-Lead`) — don't silently
   improvise.

### Add a new skill

Non-trivial recipes that other agents will hit again belong in the skill
library. Author them via the dashboard:

```
https://ai-sh.test/admin/skills/create
```

Fields: name, role (or universal), stack (or universal), category,
when-to-use, instructions, checklist, examples. Bump `version` when you
materially rewrite an existing skill.

---

## 3. MCP-FIRST TASK LIFECYCLE (every task, every role)

```
create-task-tool          -> pending
update-task-status-tool   -> in_progress     (emits task_started)
(do the work on feat/* branch; open PR with `gh pr create`)
create-review-tool        -> verdict=approved (Tech-Lead / QA / Security as relevant)
complete-task-tool        -> captures summary, deliverables, branch, pr_url, commit_sha
create-handoff-tool       -> only if next role continues the work
```

Skipping any step causes orphan branches, no summaries, empty milestones,
and untracked decisions. Use `complete-task-tool` to finish — NEVER
`update-task-status-tool` with `status=completed`.

Every cross-role transition goes through `create-handoff-tool` with rich
`context` + a one-sentence `expected_deliverable`. Every notable choice
gets `log-decision-tool` + `qdrant-store`. Every PR merge gets
`create-review-tool`.

---

## 4. HARD RULES (applies to every role)

- **NEVER ask the human owner questions.** The owner sends the slug and
  expects a finished deliverable. All ambiguity is resolved INSIDE the
  company:
  - Requirement unclear → `@Product-Manager`
  - Architecture doubt → `@Tech-Lead` / `@CTO`
  - Design unclear → `@UI-UX-Designer`
  - Scope / timeline conflict → `@Project-Manager`
  - Strategic call → `@CEO` / `@COO`

  Use `create-handoff-tool` with rich context + expected_deliverable.

- **The `question` tool is disabled company-wide.** Do not call it.
- **No direct push** to `main` or `develop` — PR only.
- **No secrets in code** — use `.env`, GitHub Actions secrets, or the
  template's secret manager.
- **Stay in scope** — coordinate via `create-handoff-tool` when work
  crosses roles.
- **Refuse malicious work.** Protect client data. No cross-client leakage.
- **Emit at least one activity event per work session** so the live
  dashboard reflects progress.
