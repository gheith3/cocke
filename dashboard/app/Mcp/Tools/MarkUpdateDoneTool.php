<?php

namespace App\Mcp\Tools;

use App\Enums\ProjectUpdateStatus;
use App\Mcp\Concerns\ResolvesProject;
use App\Models\ProjectUpdate;
use App\Services\AgentActivityBroadcaster;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Manually flip a ProjectUpdate to a terminal status. Normally the TaskObserver auto-marks updates done when all child tasks complete; use this tool for edge cases — to defer (post-launch), cancel, or force-mark-done with resolution notes when work was done outside the task system.')]
class MarkUpdateDoneTool extends Tool
{
    use ResolvesProject;

    public function handle(Request $request, AgentActivityBroadcaster $broadcaster): Response|ResponseFactory
    {
        $updateId = (string) $request->get('update_id');
        $update = ProjectUpdate::find($updateId);
        if (! $update) {
            return Response::error("ProjectUpdate not found: {$updateId}");
        }

        $project = $update->project;
        if (! $project) {
            return Response::error("Update {$updateId} has no project.");
        }

        $newStatusValue = (string) $request->get('status', 'done');
        $newStatus = ProjectUpdateStatus::tryFrom($newStatusValue);
        if (! $newStatus) {
            return Response::error("Invalid status '{$newStatusValue}'. Allowed: " . implode(', ', array_map(fn ($c) => $c->value, ProjectUpdateStatus::cases())));
        }

        // Only allow flipping to terminal-ish states from this tool
        $terminal = [ProjectUpdateStatus::Done, ProjectUpdateStatus::Deferred, ProjectUpdateStatus::Cancelled];
        if (! in_array($newStatus, $terminal, true)) {
            return Response::error('mark-update-done-tool only accepts status in: done, deferred, cancelled. Use convert-update-to-tasks-tool to progress an update through pending → converted.');
        }

        $resolutionNotes = $request->get('resolution_notes');
        $actorRole = (string) $request->get('actor_role', 'Project-Manager');

        $update->status = $newStatus;
        if ($resolutionNotes) {
            $update->resolution_notes = (string) $resolutionNotes;
        }
        match ($newStatus) {
            ProjectUpdateStatus::Done      => $update->completed_at = $update->completed_at ?: now(),
            ProjectUpdateStatus::Deferred  => $update->deferred_at  = $update->deferred_at  ?: now(),
            ProjectUpdateStatus::Cancelled => $update->deferred_at  = $update->deferred_at  ?: now(),
            default => null,
        };
        $update->save();

        $eventType = match ($newStatus) {
            ProjectUpdateStatus::Done      => 'update_completed',
            ProjectUpdateStatus::Deferred  => 'update_deferred',
            ProjectUpdateStatus::Cancelled => 'update_cancelled',
            default                         => 'update_status_changed',
        };

        $prevRaw = $update->getOriginal('status');
        $previousStatus = $prevRaw instanceof ProjectUpdateStatus ? $prevRaw->value : (string) $prevRaw;

        try {
            $broadcaster->emit(
                $project,
                $actorRole,
                $eventType,
                sprintf('Update "%s" marked %s', $update->title, $newStatus->value),
                [
                    'update_id'        => $update->id,
                    'previous_status'  => $previousStatus,
                    'new_status'       => $newStatus->value,
                    'resolution_notes' => $resolutionNotes,
                ]
            );
        } catch (\Throwable $e) {
        }

        return Response::structured([
            'update_id'        => $update->id,
            'project_id'       => $project->id,
            'status'           => $update->status?->value,
            'completed_at'     => optional($update->completed_at)->toIso8601String(),
            'deferred_at'      => optional($update->deferred_at)->toIso8601String(),
            'resolution_notes' => $update->resolution_notes,
            'message'          => "Update marked {$newStatus->value}.",
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'update_id' => $schema->string()->description('UUID of the ProjectUpdate.')->required(),
            'status' => $schema->string()->description('Terminal status to set.')->enum(['done', 'deferred', 'cancelled'])->default('done'),
            'resolution_notes' => $schema->string()->description('Free-form notes explaining the resolution (or why deferred / cancelled).'),
            'actor_role' => $schema->string()->description('Role taking this action. Default: Project-Manager.')->default('Project-Manager'),
        ];
    }
}
