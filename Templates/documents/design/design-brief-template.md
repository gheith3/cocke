# Design Brief

> **Template owner:** UI/UX Designer
> **When to use:** Every new client project + every major feature requiring new screens.
> **Approval chain:** UI/UX Designer drafts → Product Manager reviews → Client signs off on direction → Tech Lead reviews feasibility.

---

## 1. Project Info

- **Project name:** <name>
- **Brief ID:** FH-DB-YYYYMMDD-###
- **Designer:** <name>
- **Date:** YYYY-MM-DD
- **Status:** [draft | client-review | approved]
- **Client:** <client>
- **Linked PRD:** <id>
- **Linked Postgres project_id:** <uuid>

## 2. Business Goals

What does the client want to achieve with this design? (1-3 sentences)

## 3. Target Audience

- **Primary persona:** demographics, behavior, devices, accessibility needs
- **Secondary persona:** ...

## 4. Brand Guidelines

- Logo, colors, typography reference: <link>
- Voice & tone: ...
- Existing assets: ...
- New brand work needed? Y/N

## 5. Scope

### In scope
- [ ] Screen / artifact 1
- [ ] Screen / artifact 2

### Out of scope
- ...

## 6. Information Architecture

Sitemap / screen hierarchy.

## 7. Key User Flows

1. Flow A: <start> → <step> → <end>
2. Flow B: ...

## 8. Wireframes → Hi-Fi Plan

| Phase | Deliverable | Date | Reviewer |
|---|---|---|---|
| Wireframes (low-fi) | Figma file | | PM |
| Hi-fi mockups | Figma file | | Client + PM |
| Interactive prototype | Figma link | | Client |
| Design system / tokens | Figma library | | Tech Lead |
| Handoff (specs + assets) | Figma + zip | | Frontend |

## 9. Design System

- Reuse existing tokens? Y/N
- New components needed: ...
- Component naming convention: ...

## 10. Accessibility (WCAG 2.1 AA)

- [ ] Color contrast ≥ 4.5:1 (text)
- [ ] Focus states on all interactive elements
- [ ] Touch targets ≥ 44×44 px
- [ ] Screen reader labels on icons
- [ ] Keyboard navigation tested

## 11. Responsive Behavior

- Breakpoints: mobile / tablet / desktop / wide
- Mobile-first priorities: ...

## 12. References & Mood

- Competitors / inspiration: ...
- Mood board: <link>

## 13. Constraints

- Tech: must work in React + Tailwind / native iOS / etc.
- Time: ...
- Budget: ...

## 14. Success Criteria

- [ ] Client approves hi-fi by <date>
- [ ] All flows covered
- [ ] Design system documented
- [ ] Handoff complete with specs

## 15. Approvals

- [ ] UI/UX Designer (self)
- [ ] Product Manager
- [ ] Client
- [ ] Tech Lead (feasibility)

---

## MCP logging (do this when brief is approved)

```sql
INSERT INTO decisions (project_id, decided_by_role, category, title, rationale)
VALUES ('<project_id>', 'UI-UX-Designer', 'design', 'Design direction approved for <name>', '<summary>');
```

```
qdrant-store
  information: "<paragraph: design direction, brand decisions, key UX patterns chosen>"
  metadata: { "type": "decision", "category": "design", "project_id": "<uuid>", "client_id": "<uuid>", "role": "UI-UX-Designer", "importance": "high", "tags": ["brief", "design"] }
```
