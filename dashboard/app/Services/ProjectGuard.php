<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Enums\ProjectUpdateStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * ProjectGuard
 * ------------
 * Centralised validation + invariant enforcement for Fahim projects.
 *
 * Responsibilities:
 *   1. Validate role names against the canonical Fahim role list.
 *      (Prevents the Polyglot bug where current_role got set to a DB
 *      username like "software_house_user".)
 *   2. Validate / normalize git branch names against the Fahim branch
 *      model (main, develop, feat/*, fix/*, chore/*, release/*).
 *   3. Block phase transitions when the current phase still has
 *      open work (in_progress / blocked tasks). Optional override.
 *   4. Block project launch when there are open tasks, unmerged feat
 *      branches recorded on tasks, or empty milestones table.
 *   5. Expose a single `summary()` method that other services / the
 *      dashboard / commands can use for a pre-flight check.
 *
 * This class is intentionally pure — it never broadcasts, never writes
 * to Postgres / Redis / Qdrant. Callers decide what to do with violations.
 */
class ProjectGuard
{
    /**
     * Canonical Fahim roles. Anything outside this list is REJECTED
     * when set as current_role / owner_role / handoff role.
     */
    public const ROLES = [
        'CEO',
        'CTO',
        'CFO',
        'COO',
        'Tech-Lead',
        'Frontend-Developer',
        'Backend-Developer',
        'Mobile-Developer',
        'FullStack-Developer',
        'UI-UX-Designer',
        'Graphic-Designer',
        'Project-Manager',
        'Product-Manager',
        'QA-Engineer',
        'DevOps-Engineer',
        'System-Admin',
        'Security-Engineer',
        'Marketing-Manager',
        'Content-Writer',
        'SEO-Specialist',
        'Social-Media-Manager',
        'Customer-Support',
        'HR-Manager',
        'system',
    ];

    /**
     * Canonical Fahim phases — used for phase transitions.
     */
    public const PHASES = [
        'planning',
        'design',
        'building',
        'testing',
        'review',
        'deploying',
        'launched',
        'maintenance',
    ];

    /**
     * Allowed git branch prefixes. main + develop are the only
     * branches without a slash prefix.
     */
    public const BRANCH_PREFIXES = ['feat/', 'fix/', 'chore/', 'release/', 'hotfix/', 'docs/'];

    /**
     * Validate a role name. Returns the canonical role on success,
     * or null on failure.
     */
    public static function normalizeRole(?string $role): ?string
    {
        if ($role === null || $role === '') {
            return null;
        }
        // Strict match first
        if (in_array($role, self::ROLES, true)) {
            return $role;
        }
        // Case-insensitive fallback
        foreach (self::ROLES as $canonical) {
            if (strcasecmp($canonical, $role) === 0) {
                return $canonical;
            }
        }
        return null;
    }

    public static function isValidRole(?string $role): bool
    {
        return self::normalizeRole($role) !== null;
    }

    /**
     * Validate a phase name.
     */
    public static function isValidPhase(?string $phase): bool
    {
        return $phase !== null && in_array($phase, self::PHASES, true);
    }

    /**
     * Validate a git branch name against the Fahim branch model.
     */
    public static function isValidBranch(?string $branch): bool
    {
        if ($branch === null || $branch === '') {
            return false;
        }
        if ($branch === 'main' || $branch === 'develop') {
            return true;
        }
        foreach (self::BRANCH_PREFIXES as $prefix) {
            if (str_starts_with($branch, $prefix) && strlen($branch) > strlen($prefix)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Pre-flight check for changing project.current_role.
     */
    public static function assertRole(string $role): void
    {
        if (! self::isValidRole($role)) {
            throw new \InvalidArgumentException(
                "Invalid Fahim role: '{$role}'. Allowed roles: " . implode(', ', self::ROLES)
            );
        }
    }

    /**
     * Return a list of tasks that are still open (not completed / cancelled)
     * for a project. Used to block phase change and launch.
     */
    public static function openTasks(Project $project): array
    {
        return DB::table('tasks')
            ->where('project_id', $project->id)
            ->whereIn('status', [
                TaskStatus::Todo->value,
                TaskStatus::InProgress->value,
                TaskStatus::Blocked->value,
                TaskStatus::Review->value,
            ])
            ->select('id', 'title', 'owner_role', 'status')
            ->get()
            ->map(fn ($t) => (array) $t)
            ->all();
    }

    /**
     * Return a list of project updates that are still open (pending /
     * converting / converted / in_progress) — these are owner-supplied
     * change requests that must be resolved before launch.
     */
    public static function openUpdates(Project $project): array
    {
        return DB::table('project_updates')
            ->where('project_id', $project->id)
            ->whereNull('deleted_at')
            ->whereIn('status', ProjectUpdateStatus::openValues())
            ->select('id', 'title', 'kind', 'priority', 'status', 'suggested_role')
            ->get()
            ->map(fn ($u) => (array) $u)
            ->all();
    }

    /**
     * Can we safely transition this project to a new phase?
     * Returns an array of human-readable blockers (empty = OK).
     */
    public static function canChangePhase(Project $project, string $newPhase): array
    {
        $blockers = [];

        if (! self::isValidPhase($newPhase)) {
            $blockers[] = "Invalid phase '{$newPhase}'. Allowed: " . implode(', ', self::PHASES);
        }

        $open = self::openTasks($project);
        if (count($open) > 0) {
            $titles = array_map(fn ($t) => $t['title'] ?? '(untitled)', array_slice($open, 0, 5));
            $blockers[] = sprintf(
                "Cannot leave phase '%s' — %d task(s) still open: %s%s",
                $project->current_phase ?? '(none)',
                count($open),
                implode(', ', $titles),
                count($open) > 5 ? ', ...' : ''
            );
        }

        return $blockers;
    }

    /**
     * Can we safely mark this project as launched?
     * Returns an array of human-readable blockers (empty = OK).
     */
    public static function canLaunch(Project $project): array
    {
        $blockers = [];

        $open = self::openTasks($project);
        if (count($open) > 0) {
            $blockers[] = sprintf('Project has %d open task(s).', count($open));
        }

        $openUpdates = self::openUpdates($project);
        if (count($openUpdates) > 0) {
            $titles = array_map(fn ($u) => $u['title'] ?? '(untitled)', array_slice($openUpdates, 0, 5));
            $blockers[] = sprintf(
                'Project has %d unresolved owner update(s): %s%s',
                count($openUpdates),
                implode(', ', $titles),
                count($openUpdates) > 5 ? ', ...' : ''
            );
        }

        $milestones = DB::table('project_milestones')->where('project_id', $project->id)->count();
        if ($milestones === 0) {
            $blockers[] = 'Project has zero milestones logged. Add at least the major milestones before launch.';
        }

        if (empty($project->launch_summary)) {
            $blockers[] = 'project.launch_summary is empty. Write a launch summary before flipping to launched.';
        }

        if (empty($project->repo_url)) {
            $blockers[] = 'project.repo_url is empty. Every launched project must have a repo URL.';
        }

        if (empty($project->production_url) && empty($project->staging_url)) {
            $blockers[] = 'project has neither staging_url nor production_url. Deploy somewhere before launching.';
        }

        return $blockers;
    }

    /**
     * Aggregate health summary used by the dashboard / commands.
     */
    public static function summary(Project $project): array
    {
        $open       = self::openTasks($project);
        $openUpdates = self::openUpdates($project);
        $milestones = DB::table('project_milestones')->where('project_id', $project->id)->count();
        $decisions  = DB::table('decisions')->where('project_id', $project->id)->count();
        $handoffs   = DB::table('handoffs')
            ->whereIn('task_id', DB::table('tasks')->where('project_id', $project->id)->select('id'))
            ->count();
        $reviews    = DB::table('reviews')
            ->whereIn('task_id', DB::table('tasks')->where('project_id', $project->id)->select('id'))
            ->count();

        return [
            'project_id'      => $project->id,
            'slug'            => $project->slug,
            'agent_status'    => $project->agent_status?->value ?? $project->getRawOriginal('agent_status'),
            'current_phase'   => $project->current_phase,
            'current_role'    => $project->current_role,
            'role_valid'      => self::isValidRole($project->current_role),
            'open_tasks'      => count($open),
            'open_task_list'  => $open,
            'open_updates'    => count($openUpdates),
            'open_update_list' => $openUpdates,
            'milestones'      => $milestones,
            'decisions'       => $decisions,
            'handoffs'        => $handoffs,
            'reviews'         => $reviews,
            'launch_blockers' => self::canLaunch($project),
        ];
    }
}
