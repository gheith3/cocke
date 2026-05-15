<?php

namespace App\Mcp\Tools;

use App\Models\Review;
use App\Models\Task;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Record a code/design/QA/security review on a Fahim task. Captures the reviewer role, review type, verdict (approved/rejected/needs_changes), feedback text, optional checklist results, and severity. Emits a review_completed activity event.')]
class CreateReviewTool extends Tool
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

        $review = Review::create([
            'task_id'       => $task->id,
            'reviewer_role' => (string) $request->get('reviewer_role'),
            'review_type'   => (string) $request->get('review_type'),
            'verdict'       => (string) $request->get('verdict'),
            'feedback'      => (string) $request->get('feedback', ''),
            'checklist'     => $request->array('checklist') ?? [],
            'severity'      => $request->get('severity') ? (string) $request->get('severity') : null,
            'reviewed_at'   => now(),
        ]);

        if ($task->project) {
            app(AgentActivityBroadcaster::class)->emit(
                $task->project,
                (string) $request->get('reviewer_role'),
                'task_completed',
                sprintf('%s reviewed "%s" — %s',
                    $request->get('reviewer_role'),
                    Str::limit($task->title, 40),
                    $request->get('verdict')
                ),
                ['review_id' => (string) $review->id, 'task_id' => (string) $task->id]
            );
        }

        return Response::structured([
            'review_id'     => $review->id,
            'task_id'       => $task->id,
            'reviewer_role' => $review->reviewer_role,
            'verdict'       => $review->verdict?->value,
            'review_type'   => $review->review_type?->value,
            'severity'      => $review->severity,
            'reviewed_at'   => optional($review->reviewed_at)->toIso8601String(),
            'message'       => 'Review recorded + activity event emitted.',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->string()->description('UUID of the task being reviewed.')->required(),
            'reviewer_role' => $schema->string()->description('Reviewer role, e.g. Tech-Lead, CTO, QA-Engineer, Security-Engineer.')->required(),
            'review_type' => $schema->string()->description('Type of review.')->enum(['code', 'design', 'qa', 'security', 'architecture', 'content', 'final'])->required(),
            'verdict' => $schema->string()->description('Outcome of the review.')->enum(['approved', 'rejected', 'needs_changes', 'pending'])->required(),
            'feedback' => $schema->string()->description('Reviewer feedback / comments.'),
            'checklist' => $schema->array()->description('Optional checklist results, e.g. [{"item":"lighthouse","passed":true}].'),
            'severity' => $schema->string()->description('Severity (only if verdict is rejected/needs_changes).')->enum(['blocker', 'critical', 'major', 'minor', 'cosmetic']),
        ];
    }
}
