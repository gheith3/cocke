# Project Retrospective

> **Template owner:** Project Manager
> **When to use:** Every project at launch + every major milestone + after S0/S1 incidents.
> **Attendees:** PM (facilitator), Tech Lead, lead Designer, QA Engineer, DevOps Engineer, key engineers. Client retro is separate.

---

## 1. Project Info

- **Project name:**
- **Retro ID:** FH-RETRO-YYYYMMDD-###
- **Date:**
- **Facilitator:**
- **Attendees:**
- **Linked Postgres project_id:** <uuid>

## 2. By the Numbers

| Metric | Planned | Actual | Delta |
|---|---|---|---|
| Timeline (days) | | | |
| Budget ($) | | | |
| Headcount (FTE) | | | |
| Scope (features) | | | |
| Bugs found in QA | — | | |
| Bugs escaped to prod | — | | |
| Client NPS / CSAT | — | | |

## 3. Went Well 🟢

- ...
- ...

## 4. Went Poorly 🔴

- ...
- ...

## 5. Surprises / Learnings 🟡

- ...
- ...

## 6. Root Cause Analysis (for any S0/S1 incidents or major slips)

| Issue | Root cause | Contributing factors | Owner |
|---|---|---|---|
|  |  |  |  |

## 7. Action Items

| Action | Owner | Due | Postgres task_id |
|---|---|---|---|
|  |  |  |  |

## 8. Reusable Outputs to Add to `Templates/`

- [ ] Pattern X (e.g., auth flow, infra module)
- [ ] Component Y

## 9. Client Feedback (separate session — summary here)

- Quote 1:
- Quote 2:
- Renew / refer likelihood:

## 10. Closing

- [ ] Action items logged as tasks in Postgres
- [ ] Lessons stored in Qdrant (see below)
- [ ] Project status → `launched` or `archived`
- [ ] Redis `fahim:active:project:<id>` deleted

---

## MCP logging

### Update project status
```sql
UPDATE projects SET status='launched', updated_at=NOW() WHERE id='<project_id>';
```
Redis: `DEL fahim:active:project:<project_id>`

### Log each action item as a follow-up task
```sql
INSERT INTO tasks (project_id, title, type, status, priority, owner_role, description)
VALUES ('<project_id>', '<action>', 'other', 'pending', 'normal', '<owner_role>', '<context>');
```

### Store retrospective lessons in Qdrant (one entry per material lesson)
```
qdrant-store
  information: "<one paragraph per lesson: what happened, what we'd do differently, applies to which kinds of projects>"
  metadata: { "type": "lesson", "category": "<scope|estimation|tech|client|process>", "project_id": "<uuid>", "role": "Project-Manager", "importance": "high|critical", "tags": ["retro", "<area>"] }
```
