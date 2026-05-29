# Technical Specification

> **Template owner:** Tech Lead
> **When to use:** Every approved PRD that requires non-trivial engineering (new service, schema change, integration, > 3 days work).
> **Approval chain:** Tech Lead drafts → Backend/Frontend/Mobile leads review → CTO signs off → Security Engineer reviews if auth/PII/payments involved.

---

## 1. Overview

- **Feature / Service name:** <name>
- **Spec ID:** FH-TS-YYYYMMDD-###
- **Author:** <name>
- **Date:** YYYY-MM-DD
- **Status:** [draft | in-review | approved]
- **Linked PRD:** <PRD ID / link>
- **Linked Postgres project_id:** <uuid>

## 2. Context & Goals

Brief restatement of what we're building and the non-negotiable constraints from the PRD.

## 3. Architecture

### High-level diagram
```
[Client] → [API Gateway] → [Service] → [DB]
                              ↓
                          [Queue]
```

### Components
| Component | Responsibility | Tech |
|---|---|---|
|  |  |  |

## 4. Data Model

### New tables / collections
```sql
CREATE TABLE example (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  ...
);
```

### Migrations
- `YYYYMMDD_add_X` — up + down

## 5. API Design

### Endpoints
| Method | Path | Auth | Description |
|---|---|---|---|
| POST | /api/v1/... | required | ... |

### Request / Response
```json
// POST /api/v1/...
// Request
{ }
// Response 200
{ }
// Errors: 400, 401, 403, 404, 409, 422, 500
```

### Contract versioning
- Breaking change? → bump path (`/v2/`) AND notify frontend/mobile via api-changelog.md

## 6. Auth & Authorization

- Auth method: JWT / OAuth / session
- Roles required: ...
- RBAC matrix: ...

## 7. Background Jobs / Events

| Trigger | Job | Idempotent? | DLQ? |
|---|---|---|---|
|  |  |  |  |

## 8. Third-Party Integrations

| Service | Purpose | Secret mgmt | Failure handling |
|---|---|---|---|
|  |  |  |  |

## 9. Performance & Scale

- Expected QPS: ...
- Read/write ratio: ...
- Indexing strategy: ...
- Caching: Redis keys `fahim:cache:...` with TTL ...

## 10. Security

- [ ] Input validation on all endpoints
- [ ] OWASP Top 10 review
- [ ] PII fields encrypted: ...
- [ ] Rate limiting: ...
- [ ] Audit log for sensitive actions
- [ ] Secrets in env vars / secret manager only

## 11. Observability

- Logs: structured JSON, level + trace_id
- Metrics: ...
- Traces: ...
- Alerts: ...

## 12. Testing Strategy

- Unit tests: ≥ 80% coverage on new code
- Integration tests: happy path + 3 edge cases per endpoint
- Load test: P95 < Xms at QPS Y
- Security: SAST scan, dependency audit

## 13. Rollout Plan

- [ ] Feature flag: `<flag_name>`
- [ ] Staged rollout: 1% → 10% → 50% → 100%
- [ ] Rollback procedure: ...

## 14. Open Questions

- [ ] ...

## 15. Approvals

- [ ] Tech Lead
- [ ] CTO
- [ ] Security Engineer (if applicable)
- [ ] DevOps Engineer (infra impact)

---

## MCP logging (do this when spec is approved)

```sql
INSERT INTO decisions (project_id, decided_by_role, category, title, rationale)
VALUES ('<project_id>', 'Tech-Lead', 'architecture', 'Tech spec approved for <name>', '<summary>');
```

```
qdrant-store
  information: "<paragraph: architecture choice, key trade-offs, why this approach>"
  metadata: { "type": "decision", "category": "architecture", "project_id": "<uuid>", "role": "Tech-Lead", "importance": "high", "tags": ["spec", "architecture"] }
```
