# Code Review Checklist

> **Template owner:** Tech Lead
> **When to use:** Every PR before merge. Reviewer copy-pastes this into the PR comment.
> **Hard rule:** No merge without ≥1 approving review + CI green.

---

## Reviewer: _____________   Date: _____________   PR: #_______

## Correctness
- [ ] Code does what the ticket / PR description claims
- [ ] Edge cases handled (null, empty, max, concurrent)
- [ ] No off-by-one or boundary errors
- [ ] Error paths return useful errors, not silent failures
- [ ] No commented-out / dead code left behind

## Tests
- [ ] New code covered by tests (≥ 80% on changed lines)
- [ ] Tests actually assert behavior (not just `expect(true)`)
- [ ] Failure modes tested (not only happy path)
- [ ] Tests are deterministic (no flaky `sleep`, no test pollution)

## Security
- [ ] All user input validated
- [ ] No SQL string concatenation — parameterized queries only
- [ ] Auth guard / RBAC check on every new endpoint
- [ ] No secrets, tokens, or keys committed
- [ ] No PII logged at INFO level
- [ ] Dependencies audited (`npm audit` / `pip-audit` clean)

## Performance
- [ ] No N+1 queries (eager-load or batch)
- [ ] New indexes added for new query patterns
- [ ] No blocking I/O on hot paths
- [ ] Pagination on any list endpoint
- [ ] Cache where appropriate (TTL set)

## API / Contract
- [ ] OpenAPI / GraphQL schema updated
- [ ] Backward compatible (or version bumped + migration plan)
- [ ] `api-changelog.md` updated for any contract change
- [ ] Frontend / mobile notified if contract changed

## Database
- [ ] Migration has both `up` and `down`
- [ ] Migration is idempotent / safe to retry
- [ ] No long-running locks on large tables (use `CONCURRENTLY` for indexes)
- [ ] Seed scripts updated

## Code Quality
- [ ] Naming is clear and consistent with codebase
- [ ] Functions are small and single-purpose
- [ ] No magic numbers / strings (use constants / enums)
- [ ] No copy-paste — extract shared helpers
- [ ] Public APIs documented (JSDoc / docstrings)

## Lint / Type / Format
- [ ] `npm run lint` / `ruff` clean
- [ ] `tsc --noEmit` / `mypy` clean
- [ ] Formatter applied (Prettier / Black)

## Observability
- [ ] Logs include `trace_id` / `request_id`
- [ ] New error paths reported to Sentry
- [ ] New endpoints / jobs emit metrics

## Documentation
- [ ] README updated if dev setup changed
- [ ] Env vars documented in `.env.example`
- [ ] Architecture diagram updated if topology changed

---

## Verdict

- [ ] ✅ Approve
- [ ] 💬 Approve with non-blocking comments
- [ ] 🔁 Request changes
- [ ] 🚫 Block (security / architecture concern — escalate to Tech Lead)

---

## MCP logging (reviewer does this after submitting review)

```sql
INSERT INTO reviews (task_id, reviewer_role, status, comments)
VALUES ('<task_id>', '<reviewer_role>', '<approved|changes_requested|blocked>', '<summary>');

INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<task_id>', 'review_submitted', '<reviewer_role>', '{"verdict":"<approved|changes>"}'::jsonb);
```

If the review surfaced a reusable pattern or non-obvious gotcha:
```
qdrant-store
  information: "<the pattern or gotcha and why it matters>"
  metadata: { "type": "pattern|lesson", "category": "code-review", "role": "<reviewer>", "importance": "medium", "tags": ["review", "<topic>"] }
```
