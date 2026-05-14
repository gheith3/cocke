# FAHIM DATA LAYER — MCP SOP
## Workflows/data-layer-sop.md

> **Companion to root AGENTS.md Section 5.**
> This is the detailed reference for how every AI agent in Fahim uses the three MCP data systems.
> **Status:** Schema initialized, company memory seeded, ready for production use.

---

## TABLE OF CONTENTS

1. [The Three Systems at a Glance](#1-the-three-systems-at-a-glance)
2. [When to Use Which](#2-when-to-use-which)
3. [PostgreSQL — The Filing Cabinet](#3-postgresql--the-filing-cabinet)
4. [Redis — The Whiteboard](#4-redis--the-whiteboard)
5. [Qdrant — The Brain](#5-qdrant--the-brain)
6. [End-to-End Workflows](#6-end-to-end-workflows)
7. [Naming Conventions](#7-naming-conventions)
8. [Quick Reference](#8-quick-reference)

---

## 1. THE THREE SYSTEMS AT A GLANCE

| System | MCP Tool | Best For | Strength | Weakness |
|---|---|---|---|---|
| **PostgreSQL** | `postgres_query` | Structured records, joins, audit trail | ACID, durable, queryable | Slow for semantic search |
| **Redis** | `redis_get`, `redis_set`, `redis_list`, `redis_delete` | Live state, queues, locks, metrics | Sub-ms reads, pub/sub, TTL | Not durable, no relations |
| **Qdrant** | `qdrant_qdrant-store`, `qdrant_qdrant-find` | Semantic memory, "have we seen this?" | Fuzzy recall, embeddings | Eventual consistency |

**Rule of thumb:**
- **Fact** that other agents need now → Postgres
- **State** that changes fast or needs speed → Redis
- **Knowledge** that helps future work → Qdrant

---

## 2. WHEN TO USE WHICH

### Decision Tree

```
Is it a structured record (project, task, client, decision, review)?
   → YES: PostgreSQL (single source of truth)
   → NO: continue

Is it live state that changes often or needs sub-ms reads?
   → YES: Redis
   → NO: continue

Is it knowledge/context that may help future work via semantic search?
   → YES: Qdrant
   → NO: probably belongs in a markdown file in the role/project folder
```

### Examples by Use Case

| Use Case | System | Why |
|---|---|---|
| "Create new client record" | Postgres | Structured, queryable, relational |
| "What is the current status of project X?" | Postgres | Source of truth |
| "Who is currently working on what?" | Redis | Fast, live state |
| "Add task to QA queue" | Redis | Queue pattern |
| "Have we solved a bug like this before?" | Qdrant | Semantic search |
| "Log an architectural decision" | Postgres + Qdrant | Structured record + semantic memory |
| "Cache project summary for 5 minutes" | Redis | Fast, TTL'd |
| "Store client preference for dark mode" | Qdrant | Semantic recall |
| "Lock a file so two agents don't edit it" | Redis | Lock pattern with TTL |

---

## 3. POSTGRESQL — THE FILING CABINET

### 3.1 Schema Overview

| Table | Purpose | Primary Writer |
|---|---|---|
| `clients` | Client profiles, contracts, status | CEO, Project Manager |
| `projects` | Project definitions, timelines, budgets | Project Manager |
| `tasks` | Individual work items, assignments, status | Project Manager (creates), assigned role (updates) |
| `task_events` | Audit log of everything that happened to a task | Every role on action |
| `handoffs` | When work moves from role A to role B | Role finishing work |
| `decisions` | ADR-style decision log | CTO, Tech Lead, PM |
| `reviews` | Code/design/content review outcomes | Tech Lead, QA, UI/UX Lead |
| `project_milestones` | Key dates and deliverables | Project Manager |
| `employees` | Team roster, skills, departments | HR Manager |
| `company_info` | Mission, vision, values, tech stack | CEO, HR |
| `templates_index` | Reusable templates registry | Any role creating templates |
| `time_logs` | Hours spent per task/project/role | Every role |

### 3.2 Mandatory Writes

Every role MUST write to Postgres on these triggers:

#### When Starting a Task
```sql
UPDATE tasks SET status = 'in_progress', updated_at = NOW() WHERE id = $task_id;
INSERT INTO task_events (task_id, event_type, actor_role, payload) 
VALUES ($task_id, 'started', '$ROLE', '{"note":"beginning work"}'::jsonb);
```

#### When Handing Off to Another Role
```sql
INSERT INTO handoffs (task_id, from_role, to_role, context, acceptance_criteria) 
VALUES ($task_id, '$FROM_ROLE', '$TO_ROLE', '$CONTEXT', '$ACCEPTANCE_CRITERIA');

INSERT INTO task_events (task_id, event_type, actor_role, payload) 
VALUES ($task_id, 'handoff', '$FROM_ROLE', '{"to":"$TO_ROLE"}'::jsonb);

UPDATE tasks SET status = 'review', updated_at = NOW() WHERE id = $task_id;
```

#### When Making a Decision
```sql
INSERT INTO decisions (project_id, task_id, decision, rationale, alternatives, decided_by_role, impact) 
VALUES ($project_id, $task_id, '$DECISION', '$RATIONALE', '$ALTERNATIVES', '$ROLE', '$IMPACT');
```

#### When Completing a Task
```sql
UPDATE tasks SET status = 'completed', completed_at = NOW(), updated_at = NOW() WHERE id = $task_id;
INSERT INTO task_events (task_id, event_type, actor_role, payload) 
VALUES ($task_id, 'completed', '$ROLE', '{"deliverable":"$PATH"}'::jsonb);
```

#### When Hitting a Blocker
```sql
UPDATE tasks SET status = 'blocked', updated_at = NOW() WHERE id = $task_id;
INSERT INTO task_events (task_id, event_type, actor_role, payload) 
VALUES ($task_id, 'blocked', '$ROLE', '{"reason":"$REASON","escalation":"$ESCALATION_PATH"}'::jsonb);
```

#### When Passing a Review
```sql
INSERT INTO reviews (task_id, reviewer_role, review_type, verdict, feedback) 
VALUES ($task_id, '$REVIEWER_ROLE', '$TYPE', 'approved', '$FEEDBACK');
INSERT INTO task_events (task_id, event_type, actor_role, payload) 
VALUES ($task_id, 'review_passed', '$REVIEWER_ROLE', '{"verdict":"approved"}'::jsonb);
```

### 3.3 Mandatory Reads Before Starting

Every agent MUST query:

```sql
-- 1. The task itself
SELECT * FROM tasks WHERE id = $task_id;

-- 2. Recent history
SELECT * FROM task_events 
WHERE task_id = $task_id 
ORDER BY occurred_at DESC 
LIMIT 10;

-- 3. Relevant decisions
SELECT * FROM decisions 
WHERE project_id = $project_id 
ORDER BY decided_at DESC;

-- 4. Parent project context
SELECT * FROM projects WHERE id = $project_id;

-- 5. Client info (if applicable)
SELECT * FROM clients WHERE id = $client_id;
```

### 3.4 Common Queries

#### Project Dashboard
```sql
SELECT 
    p.name as project,
    p.status,
    p.deadline,
    COUNT(t.id) FILTER (WHERE t.status = 'completed') as completed_tasks,
    COUNT(t.id) FILTER (WHERE t.status = 'in_progress') as active_tasks,
    COUNT(t.id) FILTER (WHERE t.status = 'blocked') as blocked_tasks
FROM projects p
LEFT JOIN tasks t ON t.project_id = p.id
WHERE p.status != 'archived'
GROUP BY p.id, p.name, p.status, p.deadline;
```

#### Role Workload
```sql
SELECT 
    owner_role,
    COUNT(*) FILTER (WHERE status = 'todo') as todo,
    COUNT(*) FILTER (WHERE status = 'in_progress') as active,
    COUNT(*) FILTER (WHERE status = 'blocked') as blocked,
    COUNT(*) FILTER (WHERE status = 'review') as in_review
FROM tasks
WHERE status NOT IN ('completed', 'cancelled')
GROUP BY owner_role;
```

#### Recent Decisions
```sql
SELECT * FROM decisions 
WHERE project_id = $project_id 
  AND status = 'active'
ORDER BY decided_at DESC 
LIMIT 20;
```

---

## 4. REDIS — THE WHITEBOARD

### 4.1 Key Namespaces

All keys MUST start with `fahim:`. Reserved namespaces:

| Namespace | Purpose | Example |
|---|---|---|
| `fahim:active:*` | Current state of entities | `fahim:active:project:uuid` |
| `fahim:queue:<role>` | Work queue per role | `fahim:queue:qa-engineer` |
| `fahim:lock:*` | Coordination locks | `fahim:lock:task:uuid` |
| `fahim:cache:*` | Read caches | `fahim:cache:client:uuid` |
| `fahim:metric:*` | Counters and KPIs | `fahim:metric:tasks:completed:today` |
| `fahim:event:*` | Pub/sub channels | `fahim:event:task-completed` |
| `fahim:session:*` | Conversation context | `fahim:session:conv-id:context` |
| `fahim:role:status:<role>` | What each role is doing | `fahim:role:status:backend-developer` |

### 4.2 Patterns

#### Role Status Updates
```
# When starting work
redis_set fahim:role:status:backend-developer '{"status":"busy","current_task":"$TASK_ID","updated_at":"$ISO_TIMESTAMP"}'

# When finishing
redis_set fahim:role:status:backend-developer '{"status":"idle","current_task":null,"updated_at":"$ISO_TIMESTAMP"}'

# When blocked
redis_set fahim:role:status:backend-developer '{"status":"blocked","current_task":"$TASK_ID","reason":"$REASON","updated_at":"$ISO_TIMESTAMP"}'
```

#### Work Queues
```
# Add task to queue (LPUSH = newest first)
redis_set fahim:queue:backend-developer (LPUSH $TASK_ID)

# Pull next task (RPOP = oldest first, FIFO)
redis_get fahim:queue:backend-developer (RPOP)

# Peek at queue
redis_list fahim:queue:*  # list all queues
```

#### Locks (Always with TTL)
```
# Acquire lock
redis_set fahim:lock:task:$TASK_ID '$ROLE' expireSeconds=3600

# Check lock
redis_get fahim:lock:task:$TASK_ID

# Release lock
redis_delete fahim:lock:task:$TASK_ID
```

#### Caches
```
# Cache project summary
redis_set fahim:cache:project:$ID '$JSON_SUMMARY' expireSeconds=300

# Cache client info
redis_set fahim:cache:client:$ID '$JSON' expireSeconds=900
```

#### Metrics
```
# Increment counters
redis_set fahim:metric:tasks:completed:today (INCR)
redis_set fahim:metric:bugs:open (INCR)

# Decrement when resolved
redis_set fahim:metric:bugs:open (DECR)
```

#### Pub/Sub (Event Notifications)
```
# Publish event
redis_set fahim:event:task-completed (PUBLISH '{"task_id":"$ID","role":"$ROLE"}')

# Subscribe to relevant channels
# (handled by opencode MCP, not manual)
```

### 4.3 Current Baseline Keys (Initialized)

- `fahim:system:initialized` → ISO timestamp
- `fahim:metric:tasks:completed:today` → 0
- `fahim:metric:tasks:created:today` → 0
- `fahim:metric:bugs:open` → 0
- `fahim:metric:projects:active` → 0
- `fahim:role:status:<role>` → all 23 roles set to idle

---

## 5. QDRANT — THE BRAIN

### 5.1 What to Store

| ✅ Store | ❌ Don't Store |
|---|---|
| Architectural decisions with rationale | Raw structured data (use Postgres) |
| Lessons learned from completed projects | Real-time state (use Redis) |
| Common bug solutions | Secrets, credentials |
| Client preferences ("Acme hates dark mode") | Full source code files |
| Reusable code patterns descriptions | Binary assets |
| "How we solved X" notes | Full meeting transcripts (summarize first) |
| Successful proposal language | PII without consent |

### 5.2 Metadata Schema

Every memory MUST include metadata:

```json
{
  "type": "decision | lesson | pattern | client-note | bug-resolution | company | template",
  "category": "free text (e.g., 'auth', 'performance', 'pricing')",
  "project_id": "uuid or null",
  "client_id": "uuid or null",
  "role": "who stored it",
  "importance": "low | medium | high | critical",
  "tags": ["array", "of", "tags"]
}
```

### 5.3 When to Store

| Trigger | Memory Type | Writer |
|---|---|---|
| Project completes | `lesson` | PM, Tech Lead |
| Bug resolved | `bug-resolution` | Developer, QA |
| Decision made | `decision` | Any decision-maker |
| Client interaction | `client-note` | PM, Account Mgr |
| Pattern discovered | `pattern` | CTO, Tech Lead |
| Template created | `template` | Any role |
| Company policy change | `company` | CEO, HR |

### 5.4 Storage Pattern

```
qdrant-store
  information: "<detailed text describing the memory>"
  metadata: {
    "type": "lesson",
    "category": "authentication",
    "project_id": "uuid",
    "client_id": "uuid",
    "role": "backend-developer",
    "importance": "high",
    "tags": ["auth", "jwt", "security", "nextjs"]
  }
```

### 5.5 Retrieval Pattern

```
qdrant-find
  query: "how did we handle authentication for SaaS projects"
```

Returns top-N similar memories. Always check metadata to filter by project/client/type.

### 5.6 Already Seeded Memories

11 company memories stored covering:
- Mission, Vision, Values
- Services, Tech Stack
- AI Workflow, Quality Standards
- Company Structure, Task Template
- Success Metrics, Escalation Paths

---

## 6. END-TO-END WORKFLOWS

### Workflow A: New Project Intake

**Trigger:** CEO receives inquiry from "Acme Corp"

```
1. CEO creates client record
   → postgres_query: INSERT INTO clients (name='Acme Corp', ...)
   → qdrant-store: "New client Acme Corp, industry: fintech, ..."

2. CEO creates project
   → postgres_query: INSERT INTO projects (client_id=$ACME, name='Acme Dashboard', ...)
   → redis_set: fahim:active:project:$ID '{"phase":"planning","active_tasks":0}'
   → redis_set: fahim:metric:projects:active (INCR)

3. CEO assigns to PM
   → postgres_query: INSERT INTO tasks (project_id=$ID, title='Write PRD', owner_role='Project-Manager', ...)
   → redis_set: fahim:queue:project-manager (LPUSH $TASK_ID)
   → redis_set: fahim:role:status:project-manager '{"status":"busy","current_task":"$TASK_ID"}'
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='created', actor_role='CEO', ...)

4. PM writes PRD
   → postgres_query: UPDATE tasks SET status='in_progress' WHERE id=$TASK_ID
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='started', actor_role='Project-Manager', ...)
   → [PM writes PRD.md in Projects/Acme/]

5. PM completes PRD → hands off to CTO
   → postgres_query: UPDATE tasks SET status='completed', completed_at=NOW() WHERE id=$TASK_ID
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='completed', actor_role='Project-Manager', ...)
   → postgres_query: INSERT INTO handoffs (task_id=$ID, from_role='Project-Manager', to_role='CTO', context='PRD ready for architecture review', ...)
   → redis_set: fahim:role:status:project-manager '{"status":"idle"}'
   → redis_set: fahim:queue:cto (LPUSH $NEW_TASK_ID)
   → qdrant-store: "PRD for Acme Dashboard completed. Key requirements: ..." (type=lesson)

6. CTO approves architecture
   → postgres_query: INSERT INTO decisions (project_id=$ID, decision='Use Next.js + PostgreSQL + Redis', rationale='...', decided_by_role='CTO', ...)
   → qdrant-store: "Decision: Acme Dashboard uses Next.js + PostgreSQL. Rationale: ..." (type=decision)
   → [Parallel handoffs to FE/BE/Mobile devs]
```

### Workflow B: Bug Report

**Trigger:** Customer Support receives bug report

```
1. Support checks Qdrant for similar bugs
   → qdrant-find: "authentication bug login timeout"
   → If match found: check if solution applies

2. Support creates bug task
   → postgres_query: INSERT INTO tasks (project_id=$ID, title='Fix login timeout', type='bug', owner_role='Customer-Support', ...)
   → redis_set: fahim:metric:bugs:open (INCR)
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='created', actor_role='Customer-Support', ...)

3. Support hands off to QA
   → postgres_query: INSERT INTO handoffs (task_id=$ID, from_role='Customer-Support', to_role='QA-Engineer', ...)
   → redis_set: fahim:queue:qa-engineer (LPUSH $TASK_ID)

4. QA reproduces → hands off to Developer
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='handoff', actor_role='QA-Engineer', ...)
   → redis_set: fahim:queue:backend-developer (LPUSH $TASK_ID)

5. Developer fixes
   → postgres_query: UPDATE tasks SET status='completed' WHERE id=$TASK_ID
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='completed', actor_role='Backend-Developer', ...)
   → redis_set: fahim:metric:bugs:open (DECR)
   → qdrant-store: "Bug: login timeout caused by missing JWT refresh. Fix: added refresh token rotation." (type=bug-resolution)

6. DevOps deploys
   → redis_set: fahim:queue:devops-engineer (LPUSH $DEPLOY_TASK)
   → [Deploy happens]
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='completed', actor_role='DevOps-Engineer', ...)

7. Support closes ticket
   → postgres_query: INSERT INTO task_events (task_id=$ID, event_type='completed', actor_role='Customer-Support', ...)
```

### Workflow C: Decision Logging

**Trigger:** Tech Lead decides to use GraphQL instead of REST

```
1. Tech Lead logs decision
   → postgres_query: INSERT INTO decisions (project_id=$ID, decision='Use GraphQL instead of REST', rationale='Client needs flexible queries for dashboard. GraphQL reduces over-fetching.', alternatives='REST with query params, tRPC', decided_by_role='Tech-Lead', impact='high', ...)

2. Tech Lead stores in Qdrant for future reference
   → qdrant-store: "Decision: Use GraphQL for Acme Dashboard. Rationale: client needs flexible queries. Alternatives considered: REST, tRPC. Impact: high." (type=decision, category='architecture', tags=['graphql','api','architecture'])

3. Tech Lead notifies team
   → redis_set: fahim:event:decision-made (PUBLISH '{"project_id":"$ID","decision":"GraphQL","by":"Tech-Lead"}')
```

### Workflow D: Project Retrospective

**Trigger:** Project "Acme Dashboard" completes

```
1. PM marks project complete
   → postgres_query: UPDATE projects SET status='launched' WHERE id=$ID
   → redis_set: fahim:active:project:$ID (DELETE)
   → redis_set: fahim:metric:projects:active (DECR)

2. PM reads all decisions and events
   → postgres_query: SELECT * FROM decisions WHERE project_id=$ID
   → postgres_query: SELECT * FROM task_events WHERE task_id IN (SELECT id FROM tasks WHERE project_id=$ID)
   → postgres_query: SELECT * FROM reviews WHERE task_id IN (SELECT id FROM tasks WHERE project_id=$ID)

3. PM extracts lessons
   → qdrant-store: "Lesson from Acme Dashboard: GraphQL added 2 days to timeline but reduced frontend complexity by 40%. Worth it for dashboards." (type=lesson, category='project-management')
   → qdrant-store: "Lesson: Client preferred weekly demos over bi-weekly. Higher engagement, fewer surprises." (type=lesson, category='client-management')
   → qdrant-store: "Lesson: Using Redis for session cache reduced DB load by 60%. Pattern: always cache hot reads." (type=pattern, category='performance')

4. PM updates templates
   → postgres_query: INSERT INTO templates_index (name='Acme Dashboard PRD', type='PRD', file_path='Projects/Acme/PRD.md', tags=['dashboard','saas','fintech'])
```

### Workflow E: Client Preference Memory

**Trigger:** PM learns "Acme Corp hates dark mode"

```
1. PM stores in Qdrant immediately
   → qdrant-store: "Client preference: Acme Corp strongly dislikes dark mode UI. They find it unprofessional for fintech. Always use light themes for Acme." (type=client-note, client_id=$ACME_ID, importance='high', tags=['acme','ui','preference','dark-mode'])

2. Future designer searches
   → qdrant-find: "Acme Corp UI preferences"
   → Returns: "Acme Corp strongly dislikes dark mode..."
```

---

## 7. NAMING CONVENTIONS

### PostgreSQL
- snake_case for tables and columns
- Table names: plural nouns (`clients`, `projects`, `tasks`)
- Primary keys: `id` (UUID)
- Foreign keys: `<table>_id` (`client_id`, `project_id`)
- Timestamps: `created_at`, `updated_at`, `completed_at`, `occurred_at`
- JSON columns: `<name>_json` or `<name>_jsonb`

### Redis
- ALL keys start with `fahim:`
- Structure: `fahim:<domain>:<entity>:<id>` or `fahim:<domain>:<action>`
- No spaces, use hyphens: `fahim:queue:backend-developer`
- TTL always set for ephemeral data (locks, caches, sessions)
- No TTL for persistent counters and queues

### Qdrant
- Collection name: `software-house-memory` (fixed)
- Vector name: `fast-all-minilm-l6-v2` (fixed by MCP server)
- Metadata fields as defined in Section 5.2
- Information text: plain English, 1-3 sentences, specific and searchable

---

## 8. QUICK REFERENCE

### Postgres — Most Common Queries

```sql
-- Get project with tasks
SELECT p.*, t.id as task_id, t.title, t.status, t.owner_role
FROM projects p
LEFT JOIN tasks t ON t.project_id = p.id
WHERE p.id = $1;

-- Get task history
SELECT * FROM task_events 
WHERE task_id = $1 
ORDER BY occurred_at DESC;

-- Get active tasks for a role
SELECT * FROM tasks 
WHERE owner_role = '$ROLE' 
  AND status IN ('todo', 'in_progress', 'blocked');

-- Get decisions for a project
SELECT * FROM decisions 
WHERE project_id = $1 
ORDER BY decided_at DESC;

-- Get project metrics
SELECT 
    COUNT(*) FILTER (WHERE status = 'completed') as done,
    COUNT(*) FILTER (WHERE status = 'in_progress') as active,
    COUNT(*) FILTER (WHERE status = 'blocked') as blocked
FROM tasks 
WHERE project_id = $1;
```

### Redis — Most Common Operations

```
# Role status
redis_get fahim:role:status:backend-developer
redis_set fahim:role:status:backend-developer '{"status":"busy","current_task":"$ID"}'

# Queues
redis_set fahim:queue:backend-developer (LPUSH $TASK_ID)
redis_get fahim:queue:backend-developer (RPOP)

# Locks
redis_set fahim:lock:task:$ID '$ROLE' expireSeconds=3600
redis_get fahim:lock:task:$ID
redis_delete fahim:lock:task:$ID

# Metrics
redis_set fahim:metric:tasks:completed:today (INCR)
redis_get fahim:metric:tasks:completed:today

# List all role queues
redis_list fahim:queue:*
```

### Qdrant — Most Common Operations

```
# Store a memory
qdrant-store
  information: "Detailed description of what happened"
  metadata: {
    "type": "decision",
    "category": "architecture",
    "project_id": "uuid",
    "client_id": "uuid",
    "role": "Tech-Lead",
    "importance": "high",
    "tags": ["graphql", "api"]
  }

# Find similar memories
qdrant-find
  query: "how did we handle authentication"

# Find client-specific memories
qdrant-find
  query: "Acme Corp UI preferences"
```

---

**Last Updated:** 2024-05-14
**Maintained by:** All AI agents (everyone writes, everyone reads)
**Review cycle:** Quarterly or after major process change
