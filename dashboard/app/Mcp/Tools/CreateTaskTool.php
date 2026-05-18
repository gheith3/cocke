<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesProject;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Create a new task on a Fahim project. Owner role must match a known Fahim role (Frontend-Developer, Backend-Developer, UI-UX-Designer, QA-Engineer, DevOps-Engineer, etc.). The TaskObserver auto-emits task_created + pushes to the role queue in Redis. Call update-task-status-tool(status=in_progress) to trigger task_started.')]
class CreateTaskTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request): Response|ResponseFactory
    {
        $idOrSlug = (string) $request->get('id_or_slug');
        $project = $this->resolveProject($idOrSlug);
        if (! $project) {
            return Response::error("Project not found: {$idOrSlug}");
        }

        $task = Task::create([
            'project_id'      => $project->id,
            'title'           => (string) $request->get('title'),
            'description'     => (string) $request->get('description', ''),
            'type'            => (string) $request->get('type', 'feature'),
            'owner_role'      => (string) $request->get('owner_role'),
            'status'          => (string) $request->get('status', 'todo'),
            'priority'        => (string) $request->get('priority', 'normal'),
            'estimated_hours' => $request->get('estimated_hours') ? (float) $request->get('estimated_hours') : null,
            'deadline'        => $request->get('deadline') ? \Carbon\Carbon::parse((string) $request->get('deadline')) : null,
            'update_id'       => $request->get('update_id') ? (string) $request->get('update_id') : null,
            'parent_task_id'  => $request->get('parent_task_id') ? (string) $request->get('parent_task_id') : null,
        ]);

        return Response::structured([
            'task_id'         => $task->id,
            'project_id'      => $project->id,
            'title'           => $task->title,
            'type'            => $task->type?->value,
            'owner_role'      => $task->owner_role,
            'status'          => $task->status?->value,
            'priority'        => $task->priority?->value,
            'estimated_hours' => $task->estimated_hours,
            'update_id'       => $task->update_id,
            'parent_task_id'  => $task->parent_task_id,
            'message'         => 'Task created. Observer has queued it for the owner role.'
                . ($task->update_id ? ' Linked to ProjectUpdate ' . $task->update_id . '.' : ''),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id_or_slug' => $schema->string()->description('Project slug or UUID.')->required(),
            'title' => $schema->string()->description('Short task title.')->required(),
            'owner_role' => $schema->string()->description('Role assigned. One of: CEO, CTO, COO, CFO, Product-Manager, Project-Manager, Tech-Lead, Frontend-Developer, Backend-Developer, FullStack-Developer, Mobile-Developer, UI-UX-Designer, Graphic-Designer, QA-Engineer, DevOps-Engineer, Security-Engineer, Marketing-Manager, Content-Writer, SEO-Specialist, Social-Media-Manager, Customer-Support, HR-Manager, System-Admin.')->required(),
            'description' => $schema->string()->description('Detailed task description / acceptance criteria.'),
            'type' => $schema->string()->description('Task type.')->enum(['feature', 'bug', 'design', 'content', 'infra', 'research', 'review', 'other'])->default('feature'),
            'status' => $schema->string()->description('Initial status.')->enum(['todo', 'in_progress', 'blocked', 'review', 'completed', 'cancelled'])->default('todo'),
            'priority' => $schema->string()->description('Priority.')->enum(['critical', 'high', 'normal', 'low'])->default('normal'),
            'estimated_hours' => $schema->number()->description('Estimated hours to complete.'),
            'deadline' => $schema->string()->description('Deadline (ISO 8601 datetime).'),
            'update_id' => $schema->string()->description('Optional UUID of the parent project_update this task implements. Set this when converting an owner update into tasks so the update is auto-marked done when all children complete.'),
            'parent_task_id' => $schema->string()->description('Optional UUID of a parent task (for sub-task breakdowns).'),
        ];
    }
}
