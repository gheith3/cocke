# Clients/AGENTS.md — Client Relationship Hub

> This file governs how client information, contracts, and communications are managed inside Fahim.
> Every AI agent that interacts with client data MUST read this file first.

---

## 1. Purpose and Scope

The `Clients/` directory is the central repository for all client-related information that is NOT project-specific work product.

**What lives here:**
- Client profiles and contact information
- Contracts, SOWs (Statements of Work), and legal agreements
- Billing and invoicing records
- Communication logs and meeting notes
- Client feedback and satisfaction surveys
- NDA and security agreements

**What does NOT live here:**
- Project deliverables or source code → `Projects/`
- Reusable document templates → `Templates/`
- Internal workflows → `Workflows/`
- Project-specific requirements → `Projects/<client>/<project>/01-requirements/`

---

## 2. Folder Structure and Naming Conventions

### Top-Level Structure

```
Clients/
├── active/
│   └── <client-name>/
│       ├── profile/
│       ├── contracts/
│       ├── communications/
│       ├── billing/
│       └── feedback/
│
├── prospects/
│   └── <prospect-name>/
│       ├── discovery/
│       ├── proposals/
│       └── communications/
│
└── inactive/
    └── <client-name>/
        ├── archive-summary.md
        └── final-contracts/
```

### Naming Rules

| Element | Format | Example |
|---|---|---|
| Client folder | lowercase, hyphens | `acme-corp` |
| Prospect folder | lowercase, hyphens, `-prospect` suffix | `startupxyz-prospect` |
| Contract files | `contract-<type>-<date>.md` | `contract-sow-2024-05-14.md` |
| Invoice files | `invoice-<number>-<date>.md` | `invoice-042-2024-05-14.md` |
| Meeting notes | `meeting-<date>-<topic>.md` | `meeting-2024-05-14-kickoff.md` |
| Date stamps | ISO 8601 | `2024-05-14` |

**Never use spaces, uppercase, or special characters in folder names.**

---

## 3. Who Owns What (Read/Write Permissions)

| Role | Read | Write | Notes |
|---|---|---|---|
| CEO | All | All | Final authority on contracts |
| CFO | All | `billing/`, `contracts/` | Financial oversight |
| COO | All | `profile/`, `communications/` | Operations |
| Project Manager | Active clients only | `communications/`, `feedback/` | Day-to-day client contact |
| Product Manager | Active clients only | `feedback/` | Requirements gathering |
| Tech Lead | Active clients only | Read-only | Technical context |
| Customer Support | Active clients only | `communications/`, `feedback/` | Support tickets |
| Marketing Manager | All | `feedback/` (surveys) | NPS, testimonials |
| Security Engineer | All | `contracts/` (security addendums) | Compliance |
| HR | None | None | No access |
| Developers | None | None | No access — project work only |
| QA | None | None | No access |

**Sensitive financial data (bank details, payment info) must be encrypted or stored in the accounting system, NOT in plain text files here.**

---

## 4. Templates and Standards Stored Here

### profile/
- `client-profile.md` — Company overview, industry, size, key contacts
- `contacts.md` — Names, roles, emails, phone numbers, timezone
- `preferences.md` — Communication preferences, meeting cadence, reporting style

### contracts/
- `contract-master.md` — Master Service Agreement (MSA)
- `contract-sow-<project>.md` — Statement of Work per project
- `contract-nda.md` — Non-Disclosure Agreement
- `contract-security.md` — Security and data processing addendum
- `contract-amendment-<date>.md` — Any amendments

### communications/
- `meeting-notes/` — All meeting notes with dates and attendees
- `email-logs/` — Summary of key email threads (NOT full email dumps)
- `status-reports/` — Weekly/monthly status reports sent to client
- `escalations.md` — Record of any escalations and resolutions

### billing/
- `invoices/` — Invoice records and payment status
- `payment-schedule.md` — Milestones and payment terms
- `budget-tracking.md` — Actual vs. budgeted hours/costs
- `purchase-orders/` — Client POs

### feedback/
- `satisfaction-surveys/` — NPS, CSAT results
- `testimonials.md` — Approved quotes for marketing
- `improvement-requests.md` — Client suggestions for Fahim processes

### Required: client-profile.md Template

```markdown
# Client Profile: <client-name>

## Company Information
- Legal Name: <full legal name>
- Industry: <sector>
- Company Size: <employees>
- Website: <url>
- Location: <headquarters>
- Timezone: <primary timezone>

## Key Contacts
| Name | Role | Email | Phone | Timezone |
|---|---|---|---|---|
| <name> | <role> | <email> | <phone> | <tz> |

## Account History
- First Contact: <date>
- First Project: <date>
- Total Projects: <number>
- Lifetime Value: <amount>
- Payment History: [excellent | good | fair | poor]

## Communication Preferences
- Preferred Channel: [email | slack | phone | video]
- Meeting Cadence: <frequency>
- Reporting Style: [detailed | summary | dashboard]
- Escalation Contact: <name>

## Notes
<!-- Any special considerations, past issues, preferences -->

## Last Updated
<date> by <name>
```

---

## 5. How AI Agents Should Use This Directory

### When Onboarding a New Client
1. Create `Clients/active/<client-name>/` with all subfolders
2. Fill out `client-profile.md` using the template
3. Store signed contracts in `contracts/`
4. Set up `communications/` with initial meeting notes
5. Notify Project Manager and CFO

### During Active Engagement
1. Log all client meetings in `communications/meeting-notes/`
2. Send weekly status reports and archive copies here
3. Track budget vs. actual in `billing/budget-tracking.md`
4. Record client feedback in `feedback/`
5. Update `client-profile.md` if contacts or preferences change

### When Creating Proposals
1. Create `Clients/prospects/<prospect-name>/`
2. Store discovery notes in `discovery/`
3. Save proposals in `proposals/`
4. Log all communications
5. If won, move to `Clients/active/` and set up full structure
6. If lost, move to `Clients/inactive/` with loss reason documented

### AI Agent Rules
- **Never share client data between clients**
- **Never store payment details or passwords in plain text**
- **Always use the naming conventions**
- **Update client-profile.md after any significant interaction**
- **Log all client communications within 24 hours**
- **Escalate contract or billing issues to CFO immediately**
- **Use sub-agents for parallel client research tasks**

---

## 6. Maintenance and Archival Rules

### Active Clients
- `client-profile.md` reviewed and updated quarterly
- Meeting notes filed within 24 hours of meeting
- Invoices reconciled monthly
- Feedback surveys sent at project milestones and annually
- Communications older than 2 years moved to `inactive/`

### Prospects
- Review prospect pipeline weekly
- If no activity for 90 days, move to `inactive/`
- Document reason for inactivity

### Inactive Clients
- Move here after 12 months of no active projects
- Preserve all contracts and final communications
- Keep for 5 years minimum (legal requirement)
- After 5 years, confirm with CEO/CFO before deletion
- Never delete without backup

### Cleanup Tasks (Monthly)
- CFO reviews billing folder for outstanding invoices
- Project Manager checks for stale meeting notes
- COO reviews client satisfaction metrics

### Emergency Protocol
If a client relationship ends badly:
1. Document all issues in `communications/escalations.md`
2. Preserve all records for potential legal needs
3. Notify CEO and CFO immediately
4. Do NOT delete any files

---

**Last Updated:** 2024-05-14
**Owner:** COO + CFO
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
