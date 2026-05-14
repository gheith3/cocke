# FAHIM AGENT CIRCLE TEST — Mohammed Portfolio Project

## Scenario
A new customer, **Mohammed**, wants a personal portfolio website. He is a software developer with 10 years of experience in PHP, Java, Flutter, PostgreSQL, Docker.

## Expected Agent Flow

```
Customer Support (intake) 
  → Project Manager (scope + timeline)
    → Product Manager (PRD)
      → Tech Lead (architecture + estimate)
        → Frontend Developer (React/Tailwind UI)
        → Backend Developer (Laravel API)
        → UI/UX Designer (wireframes)
          → QA Engineer (test plan)
            → DevOps (deploy to staging)
              → Security Engineer (audit)
                → Marketing (SEO meta)
                  → Customer Support (delivery + close)
```

## Test Checklist

### 1. Customer Intake
- [ ] Create Client record: Mohammed, industry="Software Development", status="active"
- [ ] Log contact: email, phone, notes about tech stack

### 2. Project Creation
- [ ] Create Project: "Mohammed Personal Portfolio", type="website", status="planning"
- [ ] Budget: TBD (pro-bono / portfolio piece)
- [ ] Tech stack: React, Next.js, Tailwind CSS, Laravel, PostgreSQL
- [ ] Deadline: 2 weeks from now

### 3. Task Routing
- [ ] Create tasks with owner_role assignments:
  - [ ] "Write PRD" → Product-Manager
  - [ ] "Design wireframes" → UI-UX-Designer
  - [ ] "Setup Laravel API" → Backend-Developer
  - [ ] "Build React components" → Frontend-Developer
  - [ ] "DevOps: CI/CD pipeline" → DevOps-Engineer
  - [ ] "QA: Write test plan" → QA-Engineer
- [ ] Verify Redis queues: `fahim:queue:Product-Manager`, `fahim:queue:UI-UX-Designer`, etc.
- [ ] Verify role statuses updated to "busy"

### 4. Task Execution Simulation
- [ ] Mark "Write PRD" as completed → check task_events table for "completed" event
- [ ] Mark "Design wireframes" as in_progress → check Redis role status = "busy"
- [ ] Simulate handoff: reassign task to Frontend-Developer → check handoff event

### 5. Decision Logging
- [ ] Log decision: "Use Next.js App Router instead of Pages Router"
- [ ] Rationale: "Better SEO for portfolio, built-in image optimization"
- [ ] Check decisions table + Qdrant memory queue

### 6. Dashboard Verification
- [ ] Check https://ai-sh.test/admin — stats should show:
  - Active Projects: 1
  - Open Tasks: N
  - Role Status: some "busy"
- [ ] Check Project Overview tab — KPIs, milestones, timeline
- [ ] Check Client Overview tab — project list, task aggregates

### 7. Qdrant Memory Ingestion
- [ ] Run: `php artisan fahim:qdrant-queue:list`
- [ ] Verify decision memory is queued
- [ ] (Optional) Use Qdrant MCP to store, then mark processed

## Text to Send to New OpenCode Session

Copy-paste this into a fresh opencode session to test the full circle:

---

**PASTE BELOW INTO NEW OPENCODE SESSION:**

```
I'm Mohammed, a software developer with 10 years of experience in PHP, Java, Flutter, PostgreSQL, and Docker. I want to create a personal portfolio website to showcase my projects and skills.

Requirements:
- Modern, responsive design
- Dark/light mode toggle
- Projects showcase with filtering
- Blog section
- Contact form
- SEO optimized
- Deployed to Vercel/Netlify

My budget is flexible — this is a portfolio piece. Timeline: 2 weeks.

Please create the full project in the Fahim dashboard including:
1. Client record for me
2. Project scope and tasks
3. Route tasks to the right roles
4. Log any architectural decisions
5. Show me the dashboard overview
```

---

## Verification Commands

```bash
# Check Redis queues
cd dashboard && php artisan tinker --execute="dump(app(App\Services\RedisStatusService::class)->getDashboardPayload());"

# Check task events
cd dashboard && php artisan tinker --execute="dump(App\Models\TaskEvent::count());"

# Check Qdrant queue
cd dashboard && php artisan fahim:qdrant-queue:list

# Check dashboard stats
curl -s https://ai-sh.test/admin | grep -o "Open Tasks\|Active Projects\|Blocked" | head -5
```

## Success Criteria
- [ ] All 7 checklist items pass
- [ ] Dashboard shows live data (not empty)
- [ ] Redis reflects real role statuses
- [ ] Qdrant has at least 1 new memory from this test
- [ ] No errors in `php artisan optimize:clear`
