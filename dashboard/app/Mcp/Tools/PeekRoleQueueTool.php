<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use App\Services\ProjectGuard;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Redis;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Peek at the next N task IDs in a Fahim role queue (LRANGE on fahim:queue:<Role>). Returns the task IDs plus their titles, status, and priority from Postgres so the agent can see what is queued up without popping anything.')]
class PeekRoleQueueTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $role = (string) $request->get('role');
        if (! ProjectGuard::isValidRole($role)) {
            return Response::error("Invalid role: {$role}. Allowed: " . implode(', ', ProjectGuard::ROLES));
        }

        $limit = (int) ($request->get('limit', 10));
        $limit = max(1, min($limit, 100));

        $key = "fahim:queue:{$role}";
        $taskIds = Redis::lrange($key, 0, $limit - 1) ?: [];

        $tasks = Task::whereIn('id', $taskIds)
            ->get(['id', 'title', 'status', 'priority', 'project_id'])
            ->keyBy('id');

        $items = [];
        foreach ($taskIds as $tid) {
            $t = $tasks->get($tid);
            $items[] = [
                'task_id'    => $tid,
                'title'      => $t?->title,
                'status'     => $t?->status?->value,
                'priority'   => $t?->priority?->value,
                'project_id' => $t?->project_id,
            ];
        }

        return Response::structured([
            'role'    => $role,
            'depth'   => Redis::llen($key) ?: 0,
            'shown'   => count($items),
            'items'   => $items,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'role'  => $schema->string()->description('Role whose queue you want to peek at, e.g. Backend-Developer.')->required(),
            'limit' => $schema->integer()->description('How many queued tasks to return (1-100, default 10).')->default(10),
        ];
    }
}
