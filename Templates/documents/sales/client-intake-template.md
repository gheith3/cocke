# Client Intake Form

> **Template owner:** Project Manager
> **When to use:** First conversation with a new prospective client. Fill before any commitment or proposal.
> **Approval chain:** PM completes → COO reviews → CEO approves if contract > $20k.

---

## 1. Prospect Information

- **Company name:**
- **Contact name & title:**
- **Email / phone:**
- **Country / time zone:**
- **Industry:**
- **Company size:**
- **Website:**
- **Intake date:** YYYY-MM-DD
- **Source:** [referral | website | outbound | event | other]
- **PM owner:**

## 2. Project Snapshot

- **What do they want built?** (1-2 sentences in their words)
- **Why now? What's the trigger?**
- **Current state:** [greenfield | rebuild | enhancement to existing]
- **Type:** [web-app | mobile-app | website | design | marketing | infra | other]

## 3. Goals & Success Criteria

- Top 3 business outcomes they want
- How will they measure success?

## 4. Scope

### Must-have features
1.
2.

### Nice-to-have features
1.
2.

### Explicitly out of scope
1.

## 5. Users

- Who will use this?
- Approx. user count at launch / year 1?

## 6. Timeline

- **Hard deadlines:** (events, contracts, regulatory)
- **Desired launch date:**
- **Flexibility:** [hard | medium | flexible]

## 7. Budget

- **Stated budget:** $
- **Budget confidence:** [confirmed | rough estimate | "we'll figure it out"]
- **Payment terms preference:** [milestone | monthly | upfront]

## 8. Tech Preferences

- Preferred stack (if any):
- Existing systems to integrate with:
- Hosting preference:
- Data residency / compliance: [GDPR | HIPAA | SOC2 | none]

## 9. Design Preferences

- Existing brand assets? Y/N — link:
- Reference products they like:
- Tone / aesthetic:

## 10. Stakeholders

| Name | Role | Decision power | Comm channel |
|---|---|---|---|
|  |  |  |  |

## 11. Risks / Red Flags

- [ ] Unclear decision maker
- [ ] Unrealistic timeline
- [ ] Budget << scope
- [ ] No success criteria
- [ ] Conflicting requirements from stakeholders
- [ ] Compliance complexity (regulated industry)
- [ ] IP / NDA concerns

## 12. Fit Score

| Dimension | 1 (bad) – 5 (great) |
|---|---|
| Budget realism | |
| Timeline realism | |
| Scope clarity | |
| Stakeholder alignment | |
| Strategic fit for Fahim | |
| **Total / 25** | |

**Recommendation:** [pursue | pursue with caveats | decline]

## 13. Next Steps

- [ ] Send NDA
- [ ] Discovery call scheduled: YYYY-MM-DD
- [ ] Proposal due: YYYY-MM-DD
- [ ] Internal go/no-go review: YYYY-MM-DD

---

## MCP logging (do this immediately after intake)

```sql
-- Create client record
INSERT INTO clients (name, company, email, phone, country, industry, status)
VALUES ('<contact_name>', '<company>', '<email>', '<phone>', '<country>', '<industry>', 'prospect')
RETURNING id;

-- Log the intake event (no task yet, so reference is informational)
-- Once a discovery task exists, INSERT INTO task_events
```

```
qdrant-store
  information: "<paragraph: who they are, what they want, budget, timeline, red flags, recommendation>"
  metadata: { "type": "client-note", "category": "intake", "client_id": "<uuid>", "role": "Project-Manager", "importance": "high", "tags": ["intake", "prospect"] }
```
