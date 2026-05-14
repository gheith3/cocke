# Weekly Client Status Report

> **Template owner:** Project Manager
> **Cadence:** Every Friday by 5pm client local time.
> **Audience:** Client primary contact + Fahim PM/CEO.

---

## Project: <name>   Week: YYYY-MM-DD → YYYY-MM-DD   PM: <name>

## 1. TL;DR

🟢 / 🟡 / 🔴 — one sentence health summary.

## 2. Progress This Week

- ✅ Done: ...
- 🛠 In progress: ...

## 3. Coming Next Week

- Planned: ...

## 4. Decisions Needed From You

- [ ] Decision 1 — by <date>

## 5. Risks & Blockers

| Risk / Blocker | Impact | Owner | Mitigation |
|---|---|---|---|
|  |  |  |  |

## 6. Metrics

| Metric | This week | Trend |
|---|---|---|
| Tasks completed | | |
| Open bugs | | |
| Days to deadline | | |
| Budget burn | | |

## 7. Links

- Latest demo: <link>
- Figma: <link>
- Staging: <link>
- Roadmap: <link>

---

## MCP logging

```sql
INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES (NULL, 'status_report_sent', 'Project-Manager',
        '{"project_id":"<uuid>","week_of":"<date>","health":"green|yellow|red"}'::jsonb);
```
(Note: if `task_id` cannot be NULL in your schema, attach to a recurring "status report" task or create a project-level event task.)

If the report surfaced a client preference / risk:
```
qdrant-store
  information: "<client preference or risk and rationale>"
  metadata: { "type": "client-note", "category": "communication", "client_id": "<uuid>", "project_id": "<uuid>", "role": "Project-Manager", "importance": "medium", "tags": ["status", "client"] }
```
