# QA Test Plan

> **Template owner:** QA Engineer
> **When to use:** Every feature with a tech spec + every major release.
> **Approval chain:** QA drafts → Tech Lead reviews → PM signs off on coverage.

---

## 1. Overview

- **Feature / Release:** <name>
- **Plan ID:** FH-QA-YYYYMMDD-###
- **QA owner:**
- **Date:**
- **Status:** [draft | in-progress | passed | blocked]
- **Linked PRD:**
- **Linked Tech Spec:**
- **Linked Postgres project_id:** <uuid>

## 2. Scope

### In scope
- ...

### Out of scope
- ...

## 3. Test Strategy

- [ ] Manual exploratory
- [ ] Manual scripted
- [ ] Automated unit (dev-owned)
- [ ] Automated integration (QA-owned)
- [ ] Automated E2E (QA-owned)
- [ ] Load / performance
- [ ] Security / OWASP
- [ ] Accessibility (WCAG 2.1 AA)
- [ ] Cross-browser / cross-device
- [ ] Localization

## 4. Environments

| Env | URL | Data | Notes |
|---|---|---|---|
| Dev | | seed | continuous |
| Staging | | prod-like sanitized | release candidates |
| Prod | | real | smoke only |

## 5. Test Cases

| ID | Title | Type | Priority | Steps | Expected | Status |
|---|---|---|---|---|---|---|
| TC-001 |  | functional | P0 |  |  | pending |
| TC-002 |  |  |  |  |  |  |

(Or link to test management tool.)

## 6. Test Data

- Seed scripts: `scripts/seed-<feature>.sql`
- Synthetic users:
- PII handling: ...

## 7. Acceptance Criteria

A release is GO only when:
- [ ] 100% of P0 cases pass
- [ ] ≥ 95% of P1 cases pass
- [ ] No open S0 / S1 bugs
- [ ] Accessibility audit passed
- [ ] Performance budget met (P95 < Xms)
- [ ] Security scan clean (no high/critical)

## 8. Risks

| Risk | Mitigation |
|---|---|
|  |  |

## 9. Schedule

| Phase | Owner | Date |
|---|---|---|
| Test design | QA | |
| Dry run on staging | QA | |
| Bug fix loop | Eng | |
| Re-test | QA | |
| Sign-off | QA + PM | |

## 10. Sign-off

- [ ] QA Engineer
- [ ] Tech Lead
- [ ] Project Manager

---

## MCP logging

### When QA pass is granted
```sql
INSERT INTO reviews (task_id, reviewer_role, status, comments)
VALUES ('<feature_task_id>', 'QA-Engineer', 'approved', '<summary: cases passed, bugs found, residual risk>');

INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<feature_task_id>', 'qa_passed', 'QA-Engineer', '{"plan":"<plan_id>"}'::jsonb);
```

### If a new evergreen test pattern emerged
```
qdrant-store
  information: "<the test pattern, when to apply it, examples>"
  metadata: { "type": "pattern", "category": "qa", "role": "QA-Engineer", "importance": "medium", "tags": ["test-pattern"] }
```
