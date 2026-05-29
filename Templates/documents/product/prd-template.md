# Product Requirements Document (PRD)

> **Template owner:** Product Manager
> **When to use:** Every new feature or new client project — before any design or code work begins.
> **Approval chain:** Product Manager drafts → Project Manager reviews → CTO approves architecture impact → CEO signs off if scope > $20k or > 4 weeks.

---

## 1. Overview

- **Project / Feature name:** <name>
- **PRD ID:** FH-PRD-YYYYMMDD-###
- **Author:** <name>
- **Date:** YYYY-MM-DD
- **Status:** [draft | in-review | approved | shipped]
- **Client:** <client name or "internal">
- **Linked Postgres project_id:** <uuid>

## 2. Problem Statement

What user problem are we solving? Why now? What happens if we don't build this?

## 3. Goals & Non-Goals

### Goals
- [ ] Outcome 1 (measurable)
- [ ] Outcome 2

### Non-Goals
- Things explicitly out of scope

## 4. Target Users / Personas

- **Primary user:** <persona> — needs, context, pain points
- **Secondary user:** <persona>

## 5. User Stories

```
As a <persona>
I want to <action>
So that <outcome>
```

## 6. Functional Requirements

Numbered, testable requirements:
1. The system MUST ...
2. The system SHOULD ...
3. The system MAY ...

## 7. Non-Functional Requirements

- **Performance:** P95 < Xms
- **Availability:** 99.X%
- **Security:** OWASP Top 10 compliance, data encryption at rest + transit
- **Accessibility:** WCAG 2.1 AA
- **Browsers/Devices:** ...
- **Localization:** ...

## 8. UX Flow

High-level flow. Link to Figma when available.

## 9. Success Metrics

- North-star metric: ...
- Supporting metrics: ...
- Tracking plan: events to log

## 10. Dependencies & Risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
|  |  |  |  |

## 11. Timeline & Milestones

| Milestone | Owner | Target date |
|---|---|---|
| Design complete | UI-UX | |
| Backend ready | Backend | |
| Frontend ready | Frontend | |
| QA pass | QA | |
| Launch | DevOps | |

## 12. Open Questions

- [ ] Question 1

## 13. Approvals

- [ ] Product Manager
- [ ] Project Manager
- [ ] Tech Lead / CTO
- [ ] Client sign-off (if external)

---

## MCP logging (do this when PRD is approved)

```sql
-- Log the decision in Postgres
INSERT INTO decisions (project_id, decided_by_role, category, title, rationale)
VALUES ('<project_id>', 'Product-Manager', 'scope', 'PRD approved for <name>', '<one-line summary>');
```

```
# Store semantic memory in Qdrant
qdrant-store
  information: "<one-paragraph summary of decisions, scope, constraints>"
  metadata: { "type": "decision", "category": "scope", "project_id": "<uuid>", "role": "Product-Manager", "importance": "high", "tags": ["prd", "scope"] }
```
