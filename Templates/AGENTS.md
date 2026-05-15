# Templates/AGENTS.md — Reusable Asset Library

> This file governs how templates, standards, and reusable assets are managed inside Fahim.
> Every AI agent that creates documents or needs a starting point MUST read this file first.

---

## 0. CURRENT STATE (Bootstrap)

The folder structure in Section 2 below is the **target** state. The bootstrap set of 10 active templates currently lives **flat** at `Templates/*.md` and is indexed in Postgres (`templates_index`) + searchable in Qdrant (type=`template`).

### Available templates (MCP-discoverable)

| Template | File | Owner |
|---|---|---|
| PRD | `Templates/documents/product/prd-template.md` | Product Manager |
| Tech Spec | `Templates/documents/engineering/tech-spec-template.md` | Tech Lead |
| Design Brief | `Templates/documents/design/design-brief-template.md` | UI/UX Designer |
| Client Intake | `Templates/documents/sales/client-intake-template.md` | Project Manager |
| Bug Report | `Templates/documents/qa/bug-report-template.md` | QA / Support |
| Retrospective | `Templates/documents/management/retrospective-template.md` | Project Manager |
| Code Review Checklist | `Templates/documents/engineering/code-review-template.md` | Tech Lead |
| QA Test Plan | `Templates/documents/qa/qa-test-plan-template.md` | QA Engineer |
| Deployment Runbook | `Templates/sop/workflows/deployment-runbook-template.md` | DevOps Engineer |
| Weekly Status Report | `Templates/documents/management/weekly-status-template.md` | Project Manager |

### How to discover a template (preferred order)
1. **Postgres:** `SELECT name, type, file_path, description FROM templates_index WHERE type = '<type>' OR tags ?| array['<tag>'];`
2. **Qdrant semantic search:** `qdrant-find "template for <what you need>"` — filters by `type=template`.
3. Fallback to the file index in Section 4 below.

---

## 1. Purpose and Scope

The `Templates/` directory is Fahim's library of reusable, approved starting points for documents, code, designs, and processes.

**What lives here:**
- Document templates (PRDs, specs, meeting notes, status reports)
- Code templates and boilerplates (project scaffolding, component libraries)
- Design templates (Figma file templates, design system components)
- Email and communication templates
- Proposal and contract templates
- Checklists and standard operating procedures (SOPs)

**What does NOT live here:**
- Client-specific documents → `Projects/` or `Clients/`
- Project-specific code → `Projects/<client>/<project>/03-development/`
- Active work in progress → use `Projects/`
- One-off documents → create in relevant project/client folder

---

## 2. Folder Structure and Naming Conventions

### Top-Level Structure

```
Templates/
├── documents/
│   ├── product/
│   ├── engineering/
│   ├── design/
│   ├── qa/
│   ├── marketing/
│   └── management/
│
├── code/
│   ├── frontend/
│   ├── backend/
│   ├── mobile/
│   ├── devops/
│   └── testing/
│
├── design/
│   ├── figma/
│   ├── ui-kits/
│   └── brand-assets/
│
├── communications/
│   ├── emails/
│   ├── proposals/
│   └── presentations/
│
└── sop/
    ├── onboarding/
    ├── workflows/
    └── checklists/
```

### Naming Rules

| Element | Format | Example |
|---|---|---|
| Template file | `template-<type>-<name>.md` | `template-prd-web-app.md` |
| Code boilerplate | `boilerplate-<stack>-<purpose>/` | `boilerplate-nextjs-saas/` |
| Design file | `template-<type>-<name>.fig` | `template-mobile-app.fig` |
| SOP file | `sop-<process>-<version>.md` | `sop-code-review-v2.1.md` |
| Version tags | `v{major}.{minor}` in filename or header | `v2.1` |
| Date stamps | ISO 8601 in header only | `2024-05-14` |

**Never use spaces, uppercase, or special characters in folder names.**

---

## 3. Who Owns What (Read/Write Permissions)

| Role | Read | Write | Notes |
|---|---|---|---|
| CEO | All | `documents/management/`, `communications/proposals/` | Strategic templates |
| CTO | All | `documents/engineering/`, `code/`, `sop/` | Technical standards |
| Tech Lead | All | `code/`, `documents/engineering/` | Code patterns |
| Product Manager | All | `documents/product/` | PRDs, roadmaps |
| Project Manager | All | `documents/management/`, `sop/` | Project templates |
| UI/UX Designer | All | `design/` | Design system, Figma files |
| Graphic Designer | All | `design/brand-assets/` | Brand templates |
| QA Engineer | All | `documents/qa/`, `code/testing/` | Test templates |
| Marketing Manager | All | `communications/`, `documents/marketing/` | Campaign templates |
| Content Writer | All | `communications/emails/` | Copy templates |
| DevOps Engineer | All | `code/devops/` | Infra templates |
| Security Engineer | All | `sop/security/` | Security procedures |
| All Developers | All | Read-only | Use but don't modify |
| All Other Staff | All | Read-only | Use but don't modify |

**Only template owners can modify templates. Everyone else uses read-only copies.**

---

## 4. Templates and Standards Stored Here

### documents/product/
- `template-prd-web-app.md` — Product Requirements Document for web applications
- `template-prd-mobile-app.md` — PRD for mobile applications
- `template-roadmap.md` — Product roadmap template
- `template-user-story.md` — User story format
- `template-feature-spec.md` — Feature specification

### documents/engineering/
- `template-tech-spec.md` — Technical specification
- `template-adr.md` — Architecture Decision Record
- `template-api-doc.md` — API documentation
- `template-runbook.md` — Operational runbook

### documents/design/
- `template-design-brief.md` — Design project brief
- `template-usability-report.md` — Usability testing report

### documents/qa/
- `template-test-plan.md` — QA test plan
- `template-bug-report.md` — Bug report format
- `template-performance-report.md` — Performance testing results

### documents/marketing/
- `template-content-brief.md` — Content creation brief
- `template-seo-audit.md` — SEO audit template
- `template-campaign-plan.md` — Marketing campaign plan

### documents/management/
- `template-project-status.md` — Weekly status report
- `template-meeting-notes.md` — Meeting notes format
- `template-risk-register.md` — Risk tracking

### code/frontend/
- `boilerplate-nextjs-saas/` — Next.js SaaS starter
- `boilerplate-react-dashboard/` — React admin dashboard
- `boilerplate-vue-spa/` — Vue single-page app
- `component-library-react/` — Reusable React components

### code/backend/
- `boilerplate-fastapi/` — Python FastAPI starter
- `boilerplate-node-express/` — Node.js Express starter
- `boilerplate-go-service/` — Go microservice starter

### code/mobile/
- `boilerplate-react-native/` — React Native app starter
- `boilerplate-flutter/` — Flutter app starter

### code/devops/
- `boilerplate-docker-compose/` — Docker Compose setup
- `boilerplate-terraform-aws/` — AWS infrastructure
- `boilerplate-github-actions/` — CI/CD pipelines

### code/testing/
- `template-unit-test/` — Unit test examples per language
- `template-e2e-test/` — End-to-end test setup
- `template-load-test/` — Load testing configuration

### design/figma/
- `template-web-app.fig` — Web app Figma template
- `template-mobile-app.fig` — Mobile app Figma template
- `template-design-system.fig` — Design system starter

### design/ui-kits/
- `ui-kit-web/` — Web UI components (CSS/Tailwind)
- `ui-kit-mobile/` — Mobile UI components

### design/brand-assets/
- `template-logo-guidelines.md` — Logo usage rules
- `template-brand-colors.md` — Color palette definitions
- `template-typography.md` — Font guidelines

### communications/emails/
- `template-client-onboarding.md` — Welcome email
- `template-weekly-status.md` — Status update email
- `template-invoice-reminder.md` — Payment reminder
- `template-project-completion.md` — Handoff email

### communications/proposals/
- `template-service-proposal.md` — General service proposal
- `template-project-estimate.md` — Project cost estimate
- `template-statement-of-work.md` — SOW template

### communications/presentations/
- `template-pitch-deck.md` — Client pitch presentation
- `template-tech-review.md` — Technical review slides

### sop/onboarding/
- `sop-new-client.md` — Client onboarding checklist
- `sop-new-employee.md` — Employee onboarding (if applicable)
- `sop-new-project.md` — Project kickoff checklist

### sop/workflows/
- `sop-code-review-v2.1.md` — Code review process
- `sop-deployment-v1.3.md` — Deployment procedure
- `sop-incident-response-v1.0.md` — Incident handling
- `sop-security-review-v1.2.md` — Security review process

### sop/checklists/
- `checklist-pre-deployment.md` — Pre-deployment verification
- `checklist-design-handoff.md` — Design-to-dev handoff
- `checklist-client-handoff.md` — Final client delivery

---

## 5. How AI Agents Should Use This Directory

### When Starting Any Document
1. Check `Templates/` for an appropriate template FIRST
2. Copy the template to your working directory (project or client folder)
3. Fill in all placeholder sections
4. Do NOT edit the original template

### When Creating a New Template
1. Propose new template to the relevant owner (CTO for code, PM for product docs, etc.)
2. Get approval before adding to `Templates/`
3. Follow naming conventions
4. Include version number and last updated date
5. Add to this AGENTS.md index

### When Updating an Existing Template
1. Only the owner role can update
2. Increment version number
3. Update `last updated` date
4. Document changes in template header
5. Notify all teams of significant changes

### AI Agent Rules
- **Always use templates — never start from scratch**
- **Never modify original templates — copy and customize**
- **Suggest new templates if you find yourself repeating work**
- **Use the most specific template available** (e.g., `template-prd-mobile-app.md` over generic `template-prd-web-app.md` for mobile projects)
- **Check template version** — ensure you're using the latest
- **Report outdated templates** to the owner role

---

## 6. Maintenance and Archival Rules

### Template Lifecycle
1. **Draft** — Proposed, under review
2. **Active** — Approved, in use
3. **Deprecated** — Replaced by newer version, kept for reference
4. **Archived** — No longer used, kept for historical reference

### Maintenance Tasks (Monthly)
- Template owners review their templates for accuracy
- Check for outdated technology references
- Verify links and examples still work
- Gather feedback from users

### Version Control
- All templates must have a version number
- Major changes = new major version (v1 → v2)
- Minor fixes = new minor version (v1.1 → v1.2)
- Keep last 3 versions of frequently used templates
- Archive older versions in `Templates/archive/<year>/`

### Cleanup Tasks (Quarterly)
- Review all templates for relevance
- Archive templates for deprecated technologies
- Merge duplicate templates
- Update this AGENTS.md index

### Emergency Protocol
If a template contains an error that affects active work:
1. Fix immediately
2. Increment version
3. Notify all teams using that template
4. Review any work product created with the flawed template

---

**Last Updated:** 2024-05-14
**Owner:** CTO + Product Manager + UI/UX Designer (shared)
**Review Cycle:** Monthly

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
