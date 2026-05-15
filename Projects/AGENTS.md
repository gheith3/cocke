# Projects/AGENTS.md — Project Workspace

> This file governs how all active and archived client work is stored, organized, and accessed inside Fahim.
> Every AI agent that touches a project MUST read this file first.

---

## 1. Purpose and Scope

The `Projects/` directory is the single source of truth for all client deliverables, from initial discovery to final handoff and ongoing maintenance.

**What lives here:**
- All active client projects
- Archived / completed projects
- Project-specific documentation (PRDs, tech specs, design files)
- Source code (if not in a separate repo)
- Deployment artifacts and environment configs
- QA reports and test results
- Client communication logs and status reports

**What does NOT live here:**
- Client contracts or billing info → `Clients/`
- Reusable templates → `Templates/`
- Cross-team playbooks → `Workflows/`
- Company-wide policies → `AGENTS.md` (root)

---

## 2. Folder Structure and Naming Conventions

### Top-Level Structure

```
Projects/
├── active/
│   └── <client-name>/
│       └── <project-name>/
│           ├── 00-discovery/
│           ├── 01-requirements/
│           ├── 02-design/
│           ├── 03-development/
│           ├── 04-qa/
│           ├── 05-deployment/
│           ├── 06-maintenance/
│           └── project-status.md
│
└── archived/
    └── <client-name>/
        └── <project-name>/
            ├── final-deliverables/
            ├── handoff-docs/
            └── archive-readme.md
```

### Naming Rules

| Element | Format | Example |
|---|---|---|
| Client folder | lowercase, hyphens | `acme-corp` |
| Project folder | lowercase, hyphens | `ecommerce-platform-v2` |
| Phase folders | two-digit prefix + kebab-case | `01-requirements` |
| Date stamps | ISO 8601 | `2024-05-14` |
| Version tags | `v{major}.{minor}` | `v1.2` |
| Status files | `project-status.md` | — |

**Never use spaces, uppercase, or special characters in folder names.**

---

## 3. Who Owns What (Read/Write Permissions)

| Role | Read | Write | Notes |
|---|---|---|---|
| CEO | All | `project-status.md` only | High-level oversight |
| CTO | All | Architecture docs, tech specs | Technical authority |
| Tech Lead | All | `03-development/`, `05-deployment/` | Code review gatekeeper |
| Product Manager | All | `01-requirements/`, PRDs | Requirements owner |
| Project Manager | All | `project-status.md`, timelines | Project coordination |
| Frontend Developer | Own project | `03-development/frontend/` | Feature implementation |
| Backend Developer | Own project | `03-development/backend/` | API & services |
| Mobile Developer | Own project | `03-development/mobile/` | App builds |
| UI/UX Designer | Own project | `02-design/` | Wireframes, prototypes |
| QA Engineer | Own project | `04-qa/` | Test plans, bug reports |
| DevOps Engineer | Own project | `05-deployment/` | Infra, CI/CD |
| Security Engineer | All | Security audit docs | Vulnerability reports |
| Marketing | Own project | `06-maintenance/marketing/` | Campaign assets |
| Customer Support | Own project | `06-maintenance/support/` | Ticket logs, FAQs |
| HR / Finance | None | None | No access |

**"Own project" = only projects they are assigned to.**

---

## 4. Templates and Standards Stored Here

Each project phase has required documents:

### 00-discovery/
- `discovery-notes.md` — stakeholder interviews, market research
- `competitive-analysis.md`
- `technical-feasibility.md`

### 01-requirements/
- `PRD.md` — Product Requirements Document (from `Templates/`)
- `user-stories.md`
- `acceptance-criteria.md`

### 02-design/
- `design-system.md`
- `wireframes/` — Figma exports or PNGs
- `prototypes/` — interactive prototypes
- `ui-kit/` — reusable components

### 03-development/
- `frontend/` — source code, README, env example
- `backend/` — API code, DB schemas, migrations
- `mobile/` — app source, build configs
- `docs/` — API docs, architecture decisions (ADRs)

### 04-qa/
- `test-plan.md`
- `test-cases/` — manual + automated
- `bug-reports/` — tracked issues
- `performance-results.md`

### 05-deployment/
- `infrastructure/` — Terraform, Docker, K8s manifests
- `ci-cd/` — GitHub Actions, pipeline configs
- `environment-configs/` — staging, prod (NO secrets)
- `deployment-logs.md`

### 06-maintenance/
- `changelog.md`
- `incident-reports/`
- `support-tickets/`
- `marketing-assets/`

### project-status.md (Required)
Every active project MUST have this file at the root of the project folder.

Template:
```markdown
# Project Status: <project-name>

## Overview
- Client: <name>
- Start Date: <date>
- Target Delivery: <date>
- Current Phase: <phase>
- Status: [green | yellow | red]

## Team
- PM: <name>
- Tech Lead: <name>
- Designers: <names>
- Developers: <names>
- QA: <name>

## Progress
- [ ] Discovery
- [ ] Requirements
- [ ] Design
- [ ] Development
- [ ] QA
- [ ] Deployment
- [ ] Live

## Blockers
<!-- List any blockers with owner and ETA -->

## Next Actions
<!-- What happens next, who does it, by when -->

## Last Updated
<date> by <name>
```

---

## 5. How AI Agents Should Use This Directory

### When Starting a New Project
1. Create `Projects/active/<client>/<project>/` following the structure above
2. Copy templates from `Templates/` into the appropriate phase folders
3. Create `project-status.md` and set status to "green"
4. Notify Project Manager and relevant team leads

### During Development
1. Update `project-status.md` at least weekly
2. Store all code in `03-development/`
3. Document architecture decisions in `03-development/docs/ADRs/`
4. Commit test results to `04-qa/`
5. Never store secrets — use environment variables and reference `.env.example`

### Before Deployment
1. Ensure all QA gates passed
2. Update `05-deployment/deployment-logs.md`
3. Verify no secrets in any committed file
4. Get Tech Lead sign-off

### When Archiving
1. Move project to `Projects/archived/<client>/<project>/`
2. Create `archive-readme.md` with:
   - Project summary
   - Final deliverables list
   - Handoff notes
   - Known issues / technical debt
   - Contact person for future questions
3. Update master project registry (if maintained)

### AI Agent Rules
- **Never create files outside the project structure**
- **Never mix client data between projects**
- **Always use the naming conventions**
- **Update status files after every significant action**
- **Flag blockers immediately in status file and notify PM**
- **Use sub-agents for parallel work within a project**

---

## 6. Maintenance and Archival Rules

### Active Projects
- `project-status.md` must be updated every Monday by 10 AM
- Phase folders should be cleaned of temp files before moving to next phase
- Old branches in `03-development/` should be pruned monthly
- QA bug reports older than 6 months should be reviewed and closed or moved to maintenance

### Archival Policy
- Projects move to `archived/` 30 days after final client sign-off
- Archive must include all final deliverables and handoff docs
- Keep archived projects for 3 years minimum
- After 3 years, confirm with CEO before deletion
- Never delete without backup

### Cleanup Tasks (Monthly)
- Project Manager reviews all active projects for stale status files
- DevOps checks for old deployment artifacts
- Security Engineer scans for any exposed secrets

### Emergency Protocol
If a project is cancelled:
1. Move to `Projects/archived/<client>/<project>-cancelled/`
2. Document reason for cancellation
3. Preserve all work completed up to cancellation date
4. Notify CFO for any billing adjustments

---

**Last Updated:** 2024-05-14
**Owner:** Project Manager + Tech Lead
**Review Cycle:** Quarterly

---

## MCP-FIRST WORKFLOW (MANDATORY)

Every task you execute MUST follow the canonical loop defined in:

**`Workflows/mcp-first-workflow.md`**

Key tool calls per task:
- `update-task-status-tool` (status=`in_progress`) when you start
- `log-decision-tool` for every notable choice
- `create-handoff-tool` when work moves to another role
- `create-review-tool` before completion (Tech-Lead / QA / Security)
- `complete-task-tool` to finish (NEVER `update-task-status` to completed)
- `complete-milestone-tool` for major milestones
- Run `php dashboard/artisan fahim:project:health <slug>` before any launch
