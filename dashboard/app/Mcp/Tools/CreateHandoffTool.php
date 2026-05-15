<?php

namespace App\Mcp\Tools;

use App\Models\Handoff;
use App\Models\Task;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Record an explicit handoff between two roles on a task. Captures the context, expected deliverable, and acceptance criteria so the receiving role can continue without missing information. Also reassigns the task owner_role (TaskObserver then emits the handoff event).')]
class CreateHandoffTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $taskId = (string) $request->get('task_id');
        if (! Str::isUuid($taskId)) {
            return Response::error("task_id must be a UUID: {$taskId}");
        }
        $task = Task::with('project')->find($taskId);
        if (! $task) {
            return Response::error("Task not found: {$taskId}");
        }

        $fromRole = (string) $request->get('from_role');
        $toRole   = (string) $request->get('to_role');

        $handoff = Handoff::create([
            'task_id'              => $task->id,
            'from_role'            => $fromRole,
            'to_role'              => $toRole,
            'context'              => (string) $request->get('context', ''),
            'expected_deliverable' => (string) $request->get('expected_deliverable', ''),
            'acceptance_criteria'  => (string) $request->get('acceptance_criteria', ''),
            'status'               => 'pending',
        ]);

        // Reassign task — TaskObserver will fire the Handoff event
        $task->owner_role = $toRole;
        $task->save();

        if ($task->project) {
            app(AgentActivityBroadcaster::class)->emit(
                $task->project,
                $fromRole,
                'task_completed',
                "Handoff: {$fromRole} → {$toRole} on \"" . Str::limit($task->title, 40) . '"',
                ['handoff_id' => (string) $handoff->id, 'task_id' => (string) $task->id]
            );
        }

        return Response::structured([
            'handoff_id'           => $handoff->id,
            'task_id'              => $task->id,
            'from_role'            => $handoff->from_role,
            'to_role'              => $handoff->to_role,
            'status'               => $handoff->status?->value,
            'expected_deliverable' => $handoff->expected_deliverable,
            'message'              => 'Handoff recorded + task reassigned + activity event emitted.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->string()->description('UUID of the task being handed off.')->required(),
            'from_role' => $schema->string()->description('Role handing off the work.')->required(),
            'to_role' => $schema->string()->description('Role receiving the work.')->required(),
            'context' => $schema->string()->description('Context the receiving role needs to know.')->required(),
            'expected_deliverable' => $schema->string()->description('What the receiving role is expected to produce.')->required(),
            'acceptance_criteria' => $schema->string()->description('Acceptance criteria for the deliverable.'),
        ];
    }
}
