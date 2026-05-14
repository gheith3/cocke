# Git Workflow SOP — Fahim AI Agents

> **Scope:** Every engineering agent working on a client project.
> **Prerequisite:** `gh` CLI is pre-authenticated on the machine where opencode runs.

---

## 0. Bootstrap — Create Repo + Branches if Missing

Before any task work, the **first engineering agent** (Tech Lead or DevOps)
MUST verify the repo and required branches exist. If not, create them.

### 0.1 Check repo exists

```bash
REPO_URL=$(php artisan fahim:project:get <slug> --pretty | jq -r '.repo_url')
# REPO_URL looks like: https://github.com/<org>/<name>
REPO_PATH=$(echo "$REPO_URL" | sed -E 's#https?://github.com/##; s#\.git$##')

if ! gh repo view "$REPO_PATH" >/dev/null 2>&1; then
    echo "Repo missing — creating $REPO_PATH"
    gh repo create "$REPO_PATH" --private --description "<project name>" --confirm
fi
```

### 0.2 Clone locally into the project folder

```bash
LOCAL="Projects/<slug>/repo"
if [ ! -d "$LOCAL/.git" ]; then
    gh repo clone "$REPO_PATH" "$LOCAL"
fi
cd "$LOCAL"
```

### 0.3 Initialize if the repo is empty

```bash
if [ -z "$(git ls-remote --heads origin)" ]; then
    git checkout -b main
    echo "# <project name>" > README.md
    git add README.md
    git commit -m "chore: initial commit"
    git push -u origin main
fi
```

### 0.4 Ensure `develop` branch exists

```bash
git fetch origin
if ! git ls-remote --heads origin develop | grep -q develop; then
    git checkout main && git pull origin main
    git checkout -b develop
    git push -u origin develop
fi
```

### 0.5 Set branch protection (optional but recommended)

```bash
# Require PRs to main and develop; require 1 review
gh api -X PUT "repos/$REPO_PATH/branches/main/protection"    --input .github/branch-protection.json || true
gh api -X PUT "repos/$REPO_PATH/branches/develop/protection" --input .github/branch-protection.json || true
```

### 0.6 Emit activity event

```bash
# Inside an agent:
$broadcaster->emit($project, 'DevOps-Engineer', 'repo_bootstrap',
    "Repo + main/develop branches initialized", ['repo' => $repoUrl]);
```

---

## 1. Branch Model

```
main      ← production (deploys to production_url)
develop   ← staging    (deploys to staging_url)
feat/*    ← per-task branches
```

- `main` is always deployable to **production**.
- `develop` is always deployable to **staging**.
- Every task gets a `feat/<ticket-id>-short-name` branch from `develop`.
- No direct pushes to `main` or `develop`. Only via PR.

---

## 2. Starting a New Task

1. Pull latest `develop` (create it via step 0.4 if missing):
   ```bash
   git fetch origin
   git checkout develop && git pull origin develop
   ```
2. Create branch (if remote branch doesn't exist, the first push creates it):
   ```bash
   git checkout -b feat/FH-20260514-001-hero-section
   ```
3. Work. Commit often with clear messages:
   ```bash
   git commit -m "feat(hero): add headline, CTA, responsive layout"
   ```
4. Push branch (this creates the remote branch the first time):
   ```bash
   git push -u origin feat/FH-20260514-001-hero-section
   ```

---

## 3. Opening a Pull Request

Use `gh pr create` or open via the dashboard URL (if linked):

```bash
gh pr create \
  --base develop \
  --title "feat(hero): hero section for landing page" \
  --body "Closes #1

- Adds headline, subhead, CTA button
- Responsive (mobile / tablet / desktop)
- Lighthouse score > 90
- Screenshots attached"
```

**PR must include:**
- [ ] Ticket / task reference
- [ ] Screenshots or video (for UI changes)
- [ ] API diff or migration notes (for backend changes)
- [ ] Test coverage report
- [ ] Lighthouse report (for new pages)

---

## 4. CI / Review Gate

- PR triggers GitHub Actions: lint, typecheck, tests, build.
- Tech Lead reviews within 24h.
- **Never merge with failing CI.**
- Merge only after ≥1 approval.

```bash
gh pr merge --squash --delete-branch
```

---

## 5. Staging Deployment

Merging to `develop` auto-deploys to the project's `staging_url`.

1. Verify staging:
   ```bash
   curl -s https://staging.langs-school.com/health | jq .
   ```
2. Log deployment:
   ```bash
   php artisan fahim:project:get langs-school --pretty | jq '.staging_url'
   ```
3. Emit activity event:
   ```bash
   # via AgentActivityBroadcaster inside the agent
   $broadcaster->emit($project, 'DevOps-Engineer', 'deploy', 'Deployed v0.3.0 to staging');
   ```

---

## 6. Production Release

When staging is signed off by QA + client:

1. Open release PR: `develop → main`
2. Fill release notes (auto-generated from merged PRs)
3. Tech Lead + CTO approve
4. Merge → auto-deploy to `production_url`
5. Monitor for 30 minutes (error rate, latency, key funnels)
6. Log deployment and emit `deploy` activity event

---

## 7. Hotfix Flow

1. Branch from `main`: `hotfix/FH-20260514-001-fix-login`
2. Fix, PR to `main`, fast-track review
3. After merge, cherry-pick or merge `main → develop` to keep branches in sync

---

## 8. Where URLs Come From

The dashboard project record stores:
- `repo_url`       → GitHub repository (e.g. `https://github.com/fahim-co/langs-school`)
- `staging_url`    → Staging environment
- `production_url` → Production environment

Agents read these via:
```bash
php artisan fahim:project:get <slug> --pretty | jq '.repo_url, .staging_url, .production_url'
```

---

## 9. File Locations

| Artifact | Path |
|---|---|
| CI config | `.github/workflows/ci.yml` (inside repo) |
| Deployment logs | `Projects/<slug>/infra/deployments.md` |
| Environment vars | `Projects/<slug>/.env.example` |
| Release notes | `Projects/<slug>/CHANGELOG.md` |

---

## 10. Agent Checklist (per task)

- [ ] Branch created from `develop`
- [ ] Work committed with conventional commit messages
- [ ] PR opened to `develop` with full description
- [ ] CI green
- [ ] Tech Lead approved
- [ ] Merged and branch deleted
- [ ] Activity event emitted (`task_completed` or `deploy`)
- [ ] If this was the last task in a phase: `$broadcaster->setPhase(...)` called
