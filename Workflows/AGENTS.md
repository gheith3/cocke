# Workflows/AGENTS.md — Cross-Team Playbooks

> This file governs how cross-functional workflows, playbooks, and standard operating procedures are managed inside Fahim.
> Every AI agent that participates in multi-role processes MUST read this file first.

---

## 1. Purpose and Scope

The `Workflows/` directory contains the standardized playbooks that coordinate work across multiple roles and departments.

**What lives here:**
- Cross-team process definitions (how work flows between roles)
- Decision trees and escalation paths
- Communication protocols between teams
- Incident response playbooks
- Onboarding and offboarding procedures
- Quality gates and approval chains
- Meeting cadences and rituals

**What does NOT live here:**
- Role-specific how-to guides → `.opencode/agents/Frontend-Developer.md`, etc.
- Document templates → `Templates/`
- Project-specific plans → `Projects/`
- Client information → `Clients/`

---

## 2. Folder Structure and Naming Conventions

### Top-Level Structure

```
Workflows/
├── project-lifecycle/
│   ├── new-client-intake/
│   ├── project-kickoff/
│   ├── development-cycle/
│   ├── qa-handoff/
│   ├── deployment/
│   └── project-closure/
│
├── cross-team/
│   ├── design-to-dev-handoff/
│   ├── dev-to-qa-handoff/
│   ├── qa-to-deployment/
│   └── support-to-engineering/
│
├── incident-response/
│   ├── security-incident/
│   ├── production-outage/
│   ├── data-breach/
│   └── client-escalation/
│
├── rituals/
│   ├── standups/
│   ├── sprint-planning/
│   ├── retrospectives/
│   └── demo-days/
│
├── governance/
│   ├── approval-chains/
│   ├── escalation-paths/
│   └── decision-logs/
│
└── onboarding/
    ├── new-project/
    ├── new-team-member/
    └── new-tool-or-process/
```

### Naming Rules

| Element | Format | Example |
|---|---|---|
| Workflow folder | kebab-case | `design-to-dev-handoff/` |
| Playbook file | `playbook-<process>-<version>.md` | `playbook-security-incident-v1.2.md` |
| Decision tree | `decision-<topic>.md` | `decision-tech-stack-choice.md` |
| Protocol file | `protocol-<type>.md` | `protocol-client-communication.md` |
| Version tags | `v{major}.{minor}` | `v2.1` |
| Date stamps | ISO 8601 in header | `2024-05-14` |

**Never use spaces, uppercase, or special characters in folder names.**

---

## 3. Who Owns What (Read/Write Permissions)

| Role | Read | Write | Notes |
|---|---|---|---|
| CEO | All | `governance/`, `incident-response/` | Final authority |
| CTO | All | `project-lifecycle/development-cycle/`, `incident-response/` | Technical workflows |
| COO | All | `cross-team/`, `rituals/`, `onboarding/` | Operations |
| Tech Lead | All | `project-lifecycle/development-cycle/`, `cross-team/design-to-dev-handoff/` | Engineering workflows |
| Project Manager | All | `project-lifecycle/`, `rituals/` | Project coordination |
| Product Manager | All | `project-lifecycle/new-client-intake/` | Product workflows |
| UI/UX Designer | All | `cross-team/design-to-dev-handoff/` | Design handoff |
| QA Engineer | All | `cross-team/dev-to-qa-handoff/`, `project-lifecycle/qa-handoff/` | QA workflows |
| DevOps Engineer | All | `project-lifecycle/deployment/` | Deployment workflows |
| Security Engineer | All | `incident-response/` | Security playbooks |
| Customer Support | All | `cross-team/support-to-engineering/` | Support escalation |
| HR Manager | All | `onboarding/new-team-member/` | HR onboarding |
| All Staff | All | Read-only | Follow but don't modify |

**Only workflow owners can modify playbooks. Everyone else follows read-only copies.**

---

## 4. Templates and Standards Stored Here

### project-lifecycle/new-client-intake/
- `playbook-new-client-intake-v1.0.md` — Step-by-step from lead to signed contract
  - Step 1: Marketing generates lead
  - Step 2: CEO/COO qualifies lead
  - Step 3: Product Manager conducts discovery
  - Step 4: Tech Lead estimates effort
  - Step 5: CFO approves pricing
  - Step 6: Project Manager creates project folder
  - Step 7: Kickoff meeting scheduled

### project-lifecycle/project-kickoff/
- `playbook-project-kickoff-v1.1.md` — First 48 hours of a project
  - Attendees: PM, Tech Lead, Designer, Client
  - Outputs: Project charter, communication plan, timeline
  - RACI matrix defined

### project-lifecycle/development-cycle/
- `playbook-development-cycle-v2.0.md` — How engineering work flows
  - Sprint structure (if using sprints)
  - Branching strategy (GitFlow vs trunk-based)
  - Code review requirements
  - Definition of Done
  - Merge criteria

### project-lifecycle/qa-handoff/
- `playbook-qa-handoff-v1.2.md` — When and how dev hands to QA
  - Prerequisites for QA handoff
  - QA environment setup
  - Test data requirements
  - Bug triage process
  - Exit criteria

### project-lifecycle/deployment/
- `playbook-deployment-v1.3.md` — Path to production
  - Pre-deployment checklist
  - Staging validation
  - Production deployment steps
  - Rollback procedure
  - Post-deployment verification

### project-lifecycle/project-closure/
- `playbook-project-closure-v1.0.md` — Wrapping up a project
  - Final deliverables checklist
  - Client sign-off process
  - Knowledge transfer
  - Archive procedure
  - Lessons learned session

### cross-team/design-to-dev-handoff/
- `playbook-design-to-dev-v1.1.md` — How designs move to engineering
  - Design file organization standards
  - Asset export requirements
  - Annotation and specification standards
  - Design review meeting agenda
  - Dev handoff checklist

### cross-team/dev-to-qa-handoff/
- `playbook-dev-to-qa-v1.2.md` — How completed features move to QA
  - Feature completion criteria
  - Test environment requirements
  - Documentation to provide
  - Bug reporting standards
  - Rejection criteria (when QA sends back)

### cross-team/qa-to-deployment/
- `playbook-qa-to-deployment-v1.0.md` — QA sign-off to production
  - Release candidate criteria
  - Regression testing requirements
  - Sign-off authority
  - Hotfix procedure

### cross-team/support-to-engineering/
- `playbook-support-escalation-v1.0.md` — How support tickets escalate to dev
  - Triage levels (L1, L2, L3)
  - Escalation criteria
  - SLA targets
  - Communication during investigation
  - Resolution and closure

### incident-response/security-incident/
- `playbook-security-incident-v1.2.md` — Security breach response
  - Detection and reporting
  - Containment steps
  - Investigation procedure
  - Notification requirements (client, legal, authorities)
  - Recovery and lessons learned

### incident-response/production-outage/
- `playbook-production-outage-v1.1.md` — Service downtime response
  - On-call rotation
  - Initial response (first 5 minutes)
  - Communication plan (internal + client)
  - Recovery steps
  - Post-incident review

### incident-response/data-breach/
- `playbook-data-breach-v1.0.md` — Data breach specific response
  - Breach confirmation
  - Data impact assessment
  - Regulatory notification (GDPR, CCPA, etc.)
  - Client communication
  - Remediation

### incident-response/client-escalation/
- `playbook-client-escalation-v1.0.md` — When a client escalates an issue
  - Escalation levels (PM → COO → CEO)
  - Response time commitments
  - Communication templates
  - Resolution tracking

### rituals/standups/
- `protocol-daily-standup-v1.0.md` — Daily standup format
  - Time, attendees, duration
  - What to cover (yesterday, today, blockers)
  - Async standup option
  - Action item tracking

### rituals/sprint-planning/
- `protocol-sprint-planning-v1.0.md` — Sprint planning meeting
  - Cadence (weekly/bi-weekly)
  - Attendees
  - Agenda
  - Estimation method (story points, hours)
  - Capacity planning

### rituals/retrospectives/
- `protocol-retrospective-v1.0.md` — Team retrospective
  - Frequency
  - Format (Start/Stop/Continue, 4Ls, etc.)
  - Action item tracking
  - Follow-up process

### rituals/demo-days/
- `protocol-demo-day-v1.0.md` — Client demo meetings
  - Preparation checklist
  - Demo structure
  - Feedback collection
  - Next steps

### governance/approval-chains/
- `decision-tech-stack-choice.md` — Who approves technology decisions
- `decision-budget-overrun.md` — Who approves budget overruns
- `decision-scope-change.md` — Who approves scope changes
- `decision-hiring.md` — Who approves new hires

### governance/escalation-paths/
- `escalation-engineering.md` — Engineering blockers → Tech Lead → CTO → CEO
- `escalation-design.md` — Design blockers → UI/UX Lead → CTO
- `escalation-project.md` — Project blockers → PM → COO
- `escalation-client.md` — Client issues → PM → CEO
- `escalation-security.md` — Security issues → Security Engineer → CTO → CEO

### governance/decision-logs/
- `decision-log-template.md` — Format for logging significant decisions
  - Decision ID
  - Date
  - Context
  - Options considered
  - Decision made
  - Rationale
  - Impact
  - Decision maker

### onboarding/new-project/
- `playbook-new-project-setup-v1.0.md` — Setting up a new project
  - Folder creation
  - Tool provisioning
  - Team assignment
  - Initial meetings
  - Template initialization

### onboarding/new-team-member/
- `playbook-new-team-member-v1.0.md` — Onboarding a new human or AI agent
  - Account setup
  - Access provisioning
  - Training materials
  - Buddy assignment
  - First week checklist

### onboarding/new-tool-or-process/
- `playbook-new-tool-rollout-v1.0.md` — Introducing new tools
  - Evaluation criteria
  - Pilot program
  - Training
  - Migration plan
  - Adoption tracking

---

## 5. How AI Agents Should Use This Directory

### When Starting a Multi-Role Task
1. Check `Workflows/` for the relevant playbook FIRST
2. Read the playbook completely before taking action
3. Follow the steps in order
4. Use the correct handoff procedures between roles

### When Coordinating Across Teams
1. Identify which workflow applies
2. Notify relevant roles at the right handoff points
3. Include all required context in handoffs
4. Document decisions in `governance/decision-logs/`

### During Incidents
1. Immediately open the relevant incident playbook
2. Follow the response steps exactly
3. Log all actions taken
4. Notify the escalation chain as defined
5. Do NOT improvise — playbooks exist for a reason

### When Proposing Process Changes
1. Document proposed change in a new file
2. Get approval from workflow owner
3. Update version number
4. Communicate change to all affected teams
5. Archive old version

### AI Agent Rules
- **Always follow playbooks for cross-team work**
- **Never skip handoff steps**
- **Document all decisions in decision logs**
- **Escalate immediately when playbooks say to escalate**
- **Suggest playbook improvements if you find gaps**
- **Use sub-agents for parallel workflow steps when safe**
- **Never modify a playbook without owner approval**

---

## 6. Maintenance and Archival Rules

### Workflow Lifecycle
1. **Draft** — Proposed, under review
2. **Active** — Approved, mandatory to follow
3. **Deprecated** — Replaced, reference only
4. **Archived** — Historical record

### Maintenance Tasks (Monthly)
- Workflow owners review their playbooks
- Test playbooks with tabletop exercises (incident response)
- Gather feedback from teams using the workflows
- Update outdated steps or tools referenced

### Version Control
- All playbooks must have a version number
- Major process changes = new major version
- Minor clarifications = new minor version
- Keep last 2 versions active for transition period
- Archive older versions

### Review Cycle
- **Incident response playbooks:** Quarterly tabletop review
- **Project lifecycle playbooks:** Bi-annually
- **Cross-team handoffs:** Quarterly
- **Rituals:** Annually
- **Governance:** As needed, minimum bi-annually

### Cleanup Tasks (Quarterly)
- Archive deprecated playbooks
- Merge duplicate workflows
- Remove references to retired tools
- Update this AGENTS.md index

### Emergency Protocol
If a playbook fails during an incident:
1. Document what failed and why
2. Escalate to the owner role
3. Use best judgment to complete the task
4. After incident, update playbook to address the gap
5. Share lessons learned with all teams

---

**Last Updated:** 2024-05-14
**Owner:** COO + CTO (shared)
**Review Cycle:** Monthly for incident response, Quarterly for others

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
