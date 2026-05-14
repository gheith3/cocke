<?php

namespace App\Services;

use App\Models\QdrantMemoryQueue;

/**
 * Queues a "memory" for ingestion into the Qdrant semantic store.
 *
 * Filament/PHP cannot call the Qdrant MCP directly, so we persist the memory
 * to the `qdrant_memory_queue` Postgres table. An external worker (or AI agent
 * via MCP) picks unprocessed rows, calls qdrant-store, and marks them processed.
 *
 * Companion command: php artisan fahim:qdrant-queue:list
 */
class QdrantMemoryService
{
    /**
     * Queue a single memory for ingestion.
     *
     * @param  string  $content    The natural-language memory text
     * @param  array   $metadata   Tags: type, category, role, importance, project_id, client_id, ...
     */
    public function queue(string $content, array $metadata = []): QdrantMemoryQueue
    {
        return QdrantMemoryQueue::create([
            'created_at' => now(),
            'content'    => $content,
            'metadata'   => $metadata,
        ]);
    }

    /**
     * Queue a decision memory (convenience).
     */
    public function queueDecision(
        string $decision,
        ?string $rationale = null,
        ?string $role = null,
        ?string $projectId = null,
        ?string $taskId = null,
        ?string $impact = null,
    ): QdrantMemoryQueue {
        $content = $decision;
        if ($rationale) {
            $content .= "\n\nRationale: " . $rationale;
        }

        return $this->queue($content, array_filter([
            'type'       => 'decision',
            'category'   => 'task-decision',
            'role'       => $role,
            'project_id' => $projectId,
            'task_id'    => $taskId,
            'importance' => $impact ?? 'medium',
        ]));
    }
}
