# Deployment Runbook

> **Template owner:** DevOps Engineer
> **When to use:** Every production deployment. Update per service.
> **Hard rule:** No prod deploy without (1) green CI, (2) QA pass, (3) feature flag plan (if applicable), (4) rollback plan.

---

## 1. Service Info

- **Service name:**
- **Runbook ID:** FH-RUN-YYYYMMDD-###
- **Owner team:**
- **Repo:**
- **Runtime:** [Node 20 | Python 3.12 | Go 1.22 | other]
- **Hosting:** [AWS ECS | k8s | Vercel | Cloud Run | other]
- **Region(s):**
- **On-call:** <name / rotation>

## 2. Architecture Quick Map

```
Internet → [WAF/CDN] → [LB] → [Service pods] → [Postgres / Redis / S3 / queues]
```

## 3. Environments

| Env | URL | Database | Branch / Tag |
|---|---|---|---|
| dev | | | `main` (auto) |
| staging | | | release tag `v*-rc` |
| prod | | | release tag `v*` |

## 4. Pre-Deploy Checklist

- [ ] CI green on the release commit
- [ ] QA test plan passed (link)
- [ ] Migrations reviewed (forward + backward compatible)
- [ ] Feature flags ready (default OFF for new features)
- [ ] Secrets / env vars present in target env
- [ ] Rollback plan validated
- [ ] On-call notified
- [ ] Status page / client comms prepared (if user-visible)
- [ ] Redis `fahim:lock:deploy:<env>` acquired (TTL 1h)

## 5. Deploy Steps

1. Acquire deploy lock in Redis: `SET fahim:lock:deploy:prod 1 EX 3600 NX`
2. Run migrations (forward-compatible only):
   ```
   <command>
   ```
3. Deploy service:
   ```
   <command, e.g., terraform apply / kubectl apply / aws ecs update-service>
   ```
4. Wait for health checks green (target: < 5 min)
5. Run smoke tests:
   ```
   <command>
   ```
6. Flip feature flags if planned rollout: 1% → 10% → 50% → 100%
7. Release deploy lock: `DEL fahim:lock:deploy:prod`

## 6. Smoke Tests

- [ ] `/healthz` returns 200
- [ ] Critical user flow A works
- [ ] Critical user flow B works
- [ ] Error rate stable (Sentry / Datadog)
- [ ] Latency P95 within budget

## 7. Rollback Plan

**Trigger conditions:**
- Error rate > X% for > 5 min
- P95 latency > Yms for > 5 min
- Any S0 bug discovered

**Rollback steps:**
1. `<rollback command>`
2. Run backward migration if needed: `<command>`
3. Verify smoke tests pass on previous version
4. Post incident in `#incidents`

## 8. Observability

- **Dashboard:** <link>
- **Logs:** <link>
- **Alerts:**
  - Error rate > 1% → PagerDuty
  - P95 > Xms → Slack
  - DB CPU > 80% → Slack

## 9. Common Failure Modes

| Symptom | Likely cause | Action |
|---|---|---|
|  |  |  |

## 10. Backups & DR

- **DB backup schedule:**
- **RPO / RTO:**
- **Restore procedure:** <link>

## 11. Sign-off

- [ ] DevOps Engineer
- [ ] Tech Lead
- [ ] Security Engineer (for first deploy or auth changes)

---

## MCP logging

### On deploy start
```sql
INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<release_task_id>', 'deploy_started', 'DevOps-Engineer', '{"env":"prod","version":"<tag>"}'::jsonb);
```
Redis: `SET fahim:lock:deploy:prod 1 EX 3600 NX`

### On deploy complete
```sql
INSERT INTO task_events (task_id, event_type, actor_role, payload)
VALUES ('<release_task_id>', 'deploy_completed', 'DevOps-Engineer', '{"env":"prod","version":"<tag>","duration_s":<n>}'::jsonb);
```
Redis: `DEL fahim:lock:deploy:prod`

### On incident or notable deploy lesson
```
qdrant-store
  information: "<symptom, root cause, fix, prevention>"
  metadata: { "type": "lesson|bug-resolution", "category": "infra", "role": "DevOps-Engineer", "importance": "high|critical", "tags": ["deploy", "incident"] }
```
