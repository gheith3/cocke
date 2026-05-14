# Bug Report

> **Template owner:** Customer Support / QA Engineer
> **When to use:** Every bug — client-reported or internally discovered.
> **Workflow:** Support intake → QA reproduces → Developer fixes → QA verifies → DevOps deploys → Support closes.

---

## 1. Identification

- **Bug ID:** FH-BUG-YYYYMMDD-###
- **Reporter:** <name / role>
- **Reported at:** YYYY-MM-DD HH:MM TZ
- **Client / Project:** <name>
- **Linked Postgres task_id:** <uuid (created with type='bug')>
- **Linked project_id:** <uuid>

## 2. Severity & Priority

- **Severity:** [S0 outage | S1 critical | S2 major | S3 minor | S4 cosmetic]
- **Priority:** [P0 immediate | P1 today | P2 this week | P3 backlog]
- **Affects production?** Y/N
- **Users affected:** <count or %>
- **Workaround available?** Y/N — describe

## 3. Summary

One-line description of the bug.

## 4. Environment

- **Product / Module:**
- **Version / Commit:**
- **Environment:** [prod | staging | dev]
- **Browser / OS / Device:**
- **User account / role:**

## 5. Steps to Reproduce

1.
2.
3.

## 6. Expected vs Actual

- **Expected:**
- **Actual:**

## 7. Evidence

- Screenshots: <links>
- Video: <link>
- Console / network logs:
```
<paste>
```
- Sentry / log link:

## 8. Root Cause (filled by developer)

- **Component:**
- **Root cause:**
- **Why did tests miss it?**

## 9. Fix

- **PR:** <link>
- **Files changed:**
- **Test added:** Y/N — link
- **Migration needed:** Y/N

## 10. Verification (filled by QA)

- [ ] Reproduced original bug on bug build
- [ ] Verified fix in staging
- [ ] Verified no regressions in related flows
- [ ] Verified on all affected browsers/devices

## 11. Deployment

- **Deployed to staging:** YYYY-MM-DD by <devops>
- **Deployed to prod:** YYYY-MM-DD by <devops>
- **Feature flag:** <name or N/A>

## 12. Communication

- [ ] Client notified of fix
- [ ] Public changelog updated (if applicable)
- [ ] Post-mortem written (required for S0/S1)

## 13. Close-out

- **Closed at:** YYYY-MM-DD
- **Closed by:** <role>
- **Time to fix:** <hours>
- **Time to deploy:** <hours>

---

## MCP logging

### On open (Support / QA)
```sql
INSERT INTO tasks (project_id, title, type, status, priority, owner_role, description)
VALUES ('<project_id>', '<bug summary>', 'bug', 'pending', '<priority>', 'QA-Engineer', '<description>')
RETURNING id;

INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<task_id>', 'opened', '<reporter_role>', '{"severity":"<S?>"}'::jsonb);
```
Redis: `INCR fahim:metric:bugs:open`

### On close (Developer / QA)
```sql
UPDATE tasks SET status='completed', completed_at=NOW() WHERE id='<task_id>';
INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<task_id>', 'closed', '<role>', '{"fix_pr":"<url>"}'::jsonb);
```
Redis: `DECR fahim:metric:bugs:open`

### Always (after S1+ bugs)
```
qdrant-store
  information: "<paragraph: symptom, root cause, fix, lesson learned>"
  metadata: { "type": "bug-resolution", "category": "<area>", "project_id": "<uuid>", "role": "<fixer>", "importance": "high", "tags": ["bug", "<component>"] }
```
