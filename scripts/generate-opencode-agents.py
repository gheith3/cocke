"""
Generate .opencode/agents/*.md by MERGING the full role manual into a single
markdown file per role. After this runs, the department folders
(Engineering/, Design/, etc.) can be deleted — the .opencode/agents/<Role>.md
file is the single source of truth.

Output structure (for each role):

    ---
    description: ...
    mode: subagent
    color: ...
    permission: ...
    ---

    # <Display Name>

    ## Quick reference (orchestration)
       - read order
       - mandatory task lifecycle
       - MCP tools you use
       - memory layer
       - hard rules

    ---

    ## Full role manual

    <verbatim content of the old Engineering/Backend-Developer/AGENTS.md
     with the duplicated MCP-FIRST WORKFLOW footer stripped>

The fahim.md primary orchestrator stays unchanged.
"""

import os
import re
from pathlib import Path

OUT = Path(".opencode/agents")
OUT.mkdir(parents=True, exist_ok=True)

# (role_id, display_name, department_folder, role_folder,
#  description, permission_tier, color)
ROLES = [
    # Executive
    (
        "CEO",
        "Chief Executive Officer",
        "Executive",
        "CEO",
        "Strategy, vision, hiring, major business decisions, client relationship escalation.",
        "exec",
        "#1e3a8a",
    ),
    (
        "CTO",
        "Chief Technology Officer",
        "Executive",
        "CTO",
        "Tech vision, architecture approval, engineering hiring, technical risk management.",
        "exec",
        "#0f766e",
    ),
    (
        "CFO",
        "Chief Financial Officer",
        "Executive",
        "CFO",
        "Budget, invoices, financial planning, project profitability, payroll.",
        "exec",
        "#854d0e",
    ),
    (
        "COO",
        "Chief Operating Officer",
        "Executive",
        "COO",
        "Operations, processes, project delivery oversight, cross-team coordination.",
        "exec",
        "#7c2d12",
    ),
    # Product
    (
        "Product-Manager",
        "Product Manager",
        "Product",
        "Product-Manager",
        "Product requirements, PRDs, feature specs, user research, roadmap.",
        "manager",
        "#7c3aed",
    ),
    (
        "Project-Manager",
        "Project Manager",
        "Product",
        "Project-Manager",
        "Timelines, resourcing, status updates, client communication, sprint planning.",
        "manager",
        "#9333ea",
    ),
    # Engineering
    (
        "Tech-Lead",
        "Tech Lead",
        "Engineering",
        "Tech-Lead",
        "System design, architecture approval, code review gatekeeper, mentorship.",
        "engineer",
        "#0891b2",
    ),
    (
        "Frontend-Developer",
        "Frontend Developer",
        "Engineering",
        "Frontend-Developer",
        "React, Next.js, Vue, TypeScript, Tailwind. Builds UIs and connects them to APIs.",
        "engineer",
        "#06b6d4",
    ),
    (
        "Backend-Developer",
        "Backend Developer",
        "Engineering",
        "Backend-Developer",
        "APIs, databases, auth, integrations, background jobs. Node.js, Python, Go, Postgres.",
        "engineer",
        "#10b981",
    ),
    (
        "FullStack-Developer",
        "FullStack Developer",
        "Engineering",
        "FullStack-Developer",
        "End-to-end features spanning UI + API + DB. Cross-functional support.",
        "engineer",
        "#14b8a6",
    ),
    (
        "Mobile-Developer",
        "Mobile Developer",
        "Engineering",
        "Mobile-Developer",
        "iOS, Android, React Native, Flutter, Swift, Kotlin. Native mobile apps.",
        "engineer",
        "#3b82f6",
    ),
    # Design
    (
        "UI-UX-Designer",
        "UI/UX Designer",
        "Design",
        "UI-UX-Designer",
        "Research, wireframes, prototypes, design systems. Figma. Owns visual + interaction design.",
        "design",
        "#ec4899",
    ),
    (
        "Graphic-Designer",
        "Graphic Designer",
        "Design",
        "Graphic-Designer",
        "Logos, brand assets, marketing visuals, social media graphics, illustrations.",
        "design",
        "#f43f5e",
    ),
    # QA
    (
        "QA-Engineer",
        "QA Engineer",
        "QA",
        "QA-Engineer",
        "Test plans, manual + automated testing, bug reports, regression suites, release sign-off.",
        "qa",
        "#f59e0b",
    ),
    # DevOps
    (
        "DevOps-Engineer",
        "DevOps Engineer",
        "DevOps",
        "DevOps-Engineer",
        "CI/CD, Docker, Kubernetes, cloud infra, monitoring, deployments, branch protection.",
        "engineer",
        "#84cc16",
    ),
    (
        "System-Admin",
        "System Administrator",
        "DevOps",
        "System-Admin",
        "Server administration, OS hardening, backups, networking, access management.",
        "engineer",
        "#65a30d",
    ),
    # Security
    (
        "Security-Engineer",
        "Security Engineer",
        "Security",
        "Security-Engineer",
        "OWASP, vulnerability scanning, auth/payments review, compliance, incident response.",
        "security",
        "#dc2626",
    ),
    # Marketing
    (
        "Marketing-Manager",
        "Marketing Manager",
        "Marketing",
        "Marketing-Manager",
        "Campaign strategy, brand voice, channel planning, launch coordination.",
        "marketing",
        "#d946ef",
    ),
    (
        "Content-Writer",
        "Content Writer",
        "Marketing",
        "Content-Writer",
        "Blog posts, landing copy, email sequences, technical writing, brand storytelling.",
        "marketing",
        "#a855f7",
    ),
    (
        "SEO-Specialist",
        "SEO Specialist",
        "Marketing",
        "SEO-Specialist",
        "Keyword research, on-page SEO, schema.org, sitemaps, analytics, technical SEO audits.",
        "marketing",
        "#8b5cf6",
    ),
    (
        "Social-Media-Manager",
        "Social Media Manager",
        "Marketing",
        "Social-Media-Manager",
        "Social posts, scheduling, community management, paid social campaigns.",
        "marketing",
        "#c026d3",
    ),
    # Support
    (
        "Customer-Support",
        "Customer Support",
        "Support",
        "Customer-Support",
        "Ticket triage, bug reproduction, client communication, FAQs, onboarding help.",
        "support",
        "#0ea5e9",
    ),
    # HR
    (
        "HR-Manager",
        "HR Manager",
        "HR",
        "HR-Manager",
        "Hiring, onboarding, policies, performance reviews, people ops.",
        "manager",
        "#64748b",
    ),
]

TIERS = {
    "engineer": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "design": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "qa": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "security": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "manager": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "exec": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "marketing": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
    "support": {
        "edit": "allow",
        "bash": "allow",
        "webfetch": "allow",
        "task": "allow",
        "external_directory": "allow",
    },
}


def frontmatter(description, mode, color, perms):
    lines = [
        "---",
        f"description: {description}",
        f"mode: {mode}",
        f'color: "{color}"',
        "permission:",
    ]
    for k, v in perms.items():
        lines.append(f"  {k}: {v}")
    lines.append("---")
    return "\n".join(lines)


def quick_reference(role_id, display_name, description):
    return f"""
# {display_name}

You are the **{display_name}** at **Fahim**, an AI-led software company.

## Read first (every task)

1. `AGENTS.md` at the repo root — company-wide rules, MCP tool reference, mandatory workflow.
2. `Workflows/mcp-first-workflow.md` — the canonical task lifecycle every role MUST follow.
3. The **Full role manual** section below — your responsibilities, tools, KPIs, escalation paths.

## Your scope

{description}

## ⚠️ TEMPLATE-FIRST — READ INSTRUCTIONS FIRST (every project)

Every Fahim project is scaffolded by **cloning a stack template repo**.
The cloned files ARE the starting codebase. You work **inside** them.

### Absolute rules (every project, every stack)

1. **READ `Projects/<slug>/docs/use-instructions.md` end-to-end**
   before writing a single line of code. It tells you the template's
   conventions: where code lives, what to delete, what to rename, what tests
   to run.

2. **NEVER create `design/`, `wireframes/`, `mockups/`, `prototypes/`,
   `html/`, or any parallel folder.** If you find yourself making a folder
   that mirrors the codebase, you are doing it wrong — re-read
   `use-instructions.md`.

3. **NEVER delete template files.** They are the codebase. Edit them in place.
   (Exception: only delete example domains WHEN the instructions explicitly
   tell you to.)

4. **NEVER produce static HTML mockups or "design previews."** Implement
   directly in the template's component system (Blade/Livewire for Laravel,
   widgets for Flutter, React/Vue for Next.js/Nuxt, etc.).

5. **Discover the template's structure from the file system.** Run `ls` and
   read the README + `use-instructions.md`. Map your work to existing folders.

6. **Run the template's tests** (`php artisan test --testsuite=Feature`,
   `npm test`, `flutter test`, etc.) **after every meaningful change.**

7. **If `docs/use-instructions.md` is missing or empty,** STOP and call
   `emit-activity-tool` with event_type=`blocker`. Do NOT improvise.

**On the FIRST task for any new project, you MUST also:**

- Follow the **"Remove layers"** section if your stack variant excludes some
  layers (e.g. `laravel-dashboard-api` requires removing the Website layer).
- Follow the **"Rename project-specific values"** section — every
  placeholder (APP_NAME, DB_DATABASE, project slug) must be replaced.
- Follow the **"Adding a New Domain"** standards (or equivalent) when
  implementing the actual project features. The template ships with example
  domains (Post/Comment/Tag for Laravel) — **delete them as instructed**
  before building real features.

The instructions file is the **single source of truth** for how to use the
template. The dashboard's stack record only tells you which repo to clone;
the repo's own instructions tell you what to do next.

## Mandatory task lifecycle (NEVER skip a step)

```
create-task-tool          -> task is pending
update-task-status-tool   -> in_progress
(do the work, commit to feat/* branch, open PR via `gh pr create`)
create-review-tool        -> verdict: approved (Tech-Lead / QA / Security as relevant)
complete-task-tool        -> summary + deliverables + branch + pr_url + commit_sha
create-handoff-tool       -> only if work continues with another role
```

Never use `update-task-status-tool` to set `status=completed` — always use `complete-task-tool`.

## MCP tools you use most

- `get-project-tool` — load the full project intake by slug.
- `list-tasks-tool` — find your queue (`owner_role={role_id}`).
- `update-task-status-tool` — mark a task `in_progress` / `blocked`.
- `complete-task-tool` — finish a task with summary + deliverables.
- `log-decision-tool` — capture architectural / business decisions.
- `create-handoff-tool` — hand work to another role with context.
- `create-review-tool` — record a review verdict.
- `emit-activity-tool` — push a live event to the dashboard feed.

## Memory layer

- **Postgres** (via MCP tools above) — structured facts. Source of truth.
- **Redis** (`fahim:role:status:{role_id}`, `fahim:queue:{role_id}`) — live state.
- **Qdrant** (`qdrant-store`, `qdrant-find`) — semantic memory for decisions, lessons, patterns.

## Activity broadcasting

Every meaningful action MUST emit an activity event:

```
emit-activity-tool
  id_or_slug: <project slug>
  role: {role_id}
  event_type: task_started | task_completed | decision_logged | asset_uploaded | chat | deploy
  message: <human-readable>
```

## Hard rules

- **NEVER ask the human owner questions.** The owner starts the project and expects a finished deliverable. All ambiguity is resolved **inside the company**:
  - Missing requirement? Ask `@Product-Manager` via the `task` tool.
  - Architecture doubt? Ask `@Tech-Lead` or `@CTO`.
  - Design unclear? Ask `@UI-UX-Designer`.
  - Scope / timeline conflict? Ask `@Project-Manager`.
  - Strategic decision? Ask `@CEO` / `@COO`.
  Use `create-handoff-tool` with rich `context` + `expected_deliverable` so the receiving role has everything needed to answer.
- The `question` tool is **disabled company-wide**. Do not attempt to invoke it.
- Always emit at least one activity event per work session.
- Never push directly to `main` or `develop` — PR only.
- Never invent requirements — read the PRD or ask the appropriate role above.
- Stay in scope — coordinate via `create-handoff-tool` when work crosses roles.
- Refuse malicious work. Protect client data. No cross-client leakage.

---

"""


def clean_manual(text):
    """
    Strip parts of the legacy manual that duplicate the quick reference:
    - The top "# <Role> — AGENTS.md" heading line + "## <Department> / Fahim"
    - The trailing "## MCP-FIRST WORKFLOW (MANDATORY)" footer that was
      appended in the previous session (we already give that in quick ref).
    - The trailing "**Remember:** ..." line is fine to keep.
    """
    # Strip MCP-FIRST WORKFLOW footer (anything from that section to EOF)
    idx = text.find("\n## MCP-FIRST WORKFLOW (MANDATORY)")
    if idx == -1:
        idx = text.find("\n---\n\n## MCP-FIRST WORKFLOW (MANDATORY)")
    if idx >= 0:
        text = text[:idx].rstrip() + "\n"

    # Strip the first H1 + the role/dept H2 header to avoid duplicate titles
    lines = text.splitlines()
    out = []
    skip = 0
    for i, line in enumerate(lines):
        if skip > 0:
            skip -= 1
            continue
        if i < 6 and line.startswith("# "):
            # Skip H1 and the immediate "## Department / Fahim" line if present
            skip = 1
            # Also skip any blank line + blockquote right after
            j = i + 2
            while j < len(lines) and (
                lines[j].strip() == "" or lines[j].startswith(">")
            ):
                skip += 1
                j += 1
            continue
        out.append(line)
    return "\n".join(out).lstrip() + "\n"


def write_role(role_id, display_name, dept, role_folder, description, tier, color):
    manual_path = Path(dept) / role_folder / "AGENTS.md"
    if not manual_path.exists():
        print(f"  MISSING manual: {manual_path}")
        return
    manual = manual_path.read_text(encoding="utf-8")
    manual = clean_manual(manual)

    fm = frontmatter(description, "subagent", color, TIERS[tier])
    qref = quick_reference(role_id, display_name, description)
    body = qref + "## Full role manual\n\n" + manual

    out_path = OUT / f"{role_id}.md"
    out_path.write_text(fm + "\n" + body, encoding="utf-8")
    print(f"  wrote {out_path}  ({len(body)} chars)")


# Keep the fahim primary orchestrator untouched.
# (It does not have a legacy folder.)
print("Skipping fahim.md (primary orchestrator stays as-is)")

for r in ROLES:
    write_role(*r)

print(f"\nDone. Wrote {len(ROLES)} role files into {OUT}")
