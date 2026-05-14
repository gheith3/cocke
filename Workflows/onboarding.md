# Fahim — Agent Onboarding

> Read this file BEFORE your first task in Fahim. It explains the company layout, the data layer, and the daily mechanics of getting things done.

---

## 1. Read order (do not skip)

1. **`AGENTS.md`** at company root — the master orchestrator. Especially Section 5 (Data & Memory Layer).
2. **Your role's `AGENTS.md`** — e.g., `Engineering/Backend-Developer/AGENTS.md`.
3. **`Workflows/data-layer-sop.md`** — concrete SQL / Redis / Qdrant patterns.
4. This file (`Workflows/onboarding.md`).

---

## 2. The three data systems

| System | Container | Port | When |
|---|---|---|---|
| **PostgreSQL** — source of truth | `software-house-db` | `5811` | structured records: clients, projects, tasks, decisions, events |
| **Redis** — hot state | `software-house-redis` | `5814` | role status, queues, locks, caches, real-time metrics |
| **Qdrant** — semantic memory | `software-house-qdrant` | `5812` (http) / `5813` (grpc) | decisions, lessons, patterns, client notes, bug resolutions, templates |

### Connection details

- **Postgres URL:** `postgresql://software_house_user:software_house_secret@localhost:5811/software_house`
- **Redis URL:** `redis://localhost:5814`
- **Qdrant URL:** `http://127.0.0.1:5812` — collection `software-house-memory`, vector `fast-all-minilm-l6-v2` (384 dim, Cosine)

All three are exposed to AI agents via MCP servers configured in `opencode.json`.

### Postgres MCP — read + write

The Postgres MCP server runs in **unrestricted access mode** (`crystaldba/postgres-mcp`), so AI agents can SELECT, INSERT, UPDATE, DELETE, and run DDL directly via the `execute_sql` tool.

**Fallback for scripts and CI (no MCP context needed):**
```powershell
# PowerShell
pwsh -File scripts\db-write.ps1 -Sql "INSERT INTO ..."
pwsh -File scripts\db-write.ps1 -File "scripts\sql\my-script.sql"
```
```bash
# Bash / WSL
./scripts/db-write.sh -s "INSERT INTO ..."
./scripts/db-write.sh -f scripts/sql/my-script.sql
```

Under the hood both call `docker exec software-house-db psql ...`. Use these whenever you need a transactional batch run from outside an MCP session (seed scripts, migrations, scheduled jobs).

---

## 3. Start-of-task ritual (every agent, every task)

```
1. READ
   - postgres: SELECT * FROM tasks WHERE id = $1;
              SELECT * FROM task_events WHERE task_id = $1 ORDER BY occurred_at DESC LIMIT 10;
              SELECT * FROM decisions WHERE project_id = $project ORDER BY decided_at DESC;
   - qdrant:   qdrant-find "<keywords from the task>"
   - redis:    GET fahim:active:project:<id>

2. CLAIM
   - db-write: UPDATE tasks SET status='in_progress' WHERE id = $1;
               INSERT INTO task_events (task_id, event_type, actor_role) VALUES ($1, 'started', '<your-role>');
   - redis:   SET fahim:role:status:<your-role> busy

3. WORK
   - Follow the role's playbook and any tech-spec / design-brief / etc.
   - For non-trivial decisions: INSERT INTO decisions + qdrant-store the rationale.
   - When handing off to another role:
       INSERT INTO handoffs (...) + task_events(event_type='handoff');
       LPUSH fahim:queue:<to_role> <task_id>;

4. CLOSE
   - db-write: UPDATE tasks SET status='completed', completed_at=NOW() WHERE id = $1;
               INSERT INTO task_events (task_id, event_type, actor_role) VALUES ($1, 'completed', '<your-role>');
   - redis:   SET fahim:role:status:<your-role> idle
              INCR fahim:metric:tasks:completed:today
   - qdrant:  store any lesson worth remembering (type=lesson|pattern|bug-resolution)
```

If you hit a blocker:
```
db-write: UPDATE tasks SET status='blocked' WHERE id = $1;
          INSERT INTO task_events (task_id, event_type, actor_role, payload)
          VALUES ($1, 'blocked', '<your-role>', '{"reason":"..."}'::jsonb);
redis:    SET fahim:role:status:<your-role> blocked
```
Then escalate per your role's `AGENTS.md` "Escalation Path".

---

## 4. Templates — don't start from scratch

The `templates_index` table and Qdrant (type=`template`) both contain the active 10 templates. Discover one of two ways:

```sql
-- by type
SELECT name, file_path, description FROM templates_index WHERE type = 'prd';
-- by tag
SELECT name, file_path FROM templates_index WHERE tags ?| array['design','wireframes'];
```
```
qdrant-find "template for writing a technical specification"
```

Available right now: PRD, Tech Spec, Design Brief, Client Intake, Bug Report, Retrospective, Code Review Checklist, QA Test Plan, Deployment Runbook, Weekly Status Report.

Copy → fill in → save inside `Projects/<client>/<project>/`. **Never edit the original template.**

---

## 5. Daily mechanics

### Start your shift
```powershell
pwsh -File scripts\health-check.ps1     # verifies all 3 MCP systems
```

### See what's queued for your role
```bash
docker exec software-house-redis redis-cli LRANGE fahim:queue:<your-role> 0 -1
```

### See your current status across the company
```sql
SELECT role, status FROM (
  SELECT 'CEO' role UNION ALL SELECT 'CTO' UNION ALL SELECT 'Tech-Lead' /* ... */
) r, LATERAL (SELECT 'x' status) s;
```
Or just dump Redis:
```bash
docker exec software-house-redis redis-cli --scan --pattern "fahim:role:status:*"
```

### Check metrics
```bash
docker exec software-house-redis redis-cli MGET \
  fahim:metric:tasks:completed:today \
  fahim:metric:tasks:created:today \
  fahim:metric:bugs:open \
  fahim:metric:projects:active
```

---

## 6. Naming conventions

- **Postgres:** snake_case tables and columns. UUIDs everywhere for IDs.
- **Redis keys:** always prefix with `fahim:`. Reserved namespaces:
  - `fahim:active:*` — current state
  - `fahim:queue:<role>` — work queue per role
  - `fahim:lock:*` — coordination locks (TTL ≤ 1h)
  - `fahim:cache:*` — read caches (TTL ≤ 1h)
  - `fahim:metric:*` — counters
  - `fahim:event:*` — pub/sub channels
  - `fahim:session:*` — conversation context (TTL 24h)
  - `fahim:role:status:<role>` — `idle` / `busy` / `blocked`
- **Qdrant metadata:**
  ```json
  {
    "type": "decision | lesson | pattern | client-note | bug-resolution | template",
    "category": "free text (auth, performance, brand, etc.)",
    "project_id": "uuid or null",
    "client_id": "uuid or null",
    "role": "who stored it",
    "importance": "low | medium | high | critical",
    "tags": ["array", "of", "tags"]
  }
  ```

---

## 7. Hard rules

1. Read the master `AGENTS.md` and your role's `AGENTS.md` before acting.
2. Use templates from `Templates/`; never start documents from scratch.
3. Every task transition (start, handoff, complete, block) **must** be logged to Postgres + Redis.
4. Every non-trivial decision **must** be logged to Postgres `decisions` + Qdrant.
5. Never commit secrets. Never reuse client data across clients.
6. Never modify another role's templates or AGENTS.md without their owner's approval.
7. If anything is unclear: ask before guessing.

---

**Welcome to Fahim. Now go ship something excellent.**
