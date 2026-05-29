<?php

namespace App\Mcp\Tools;

use App\Services\RedisStatusService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('List the current depth of every Fahim role work queue in Redis (fahim:queue:<Role>). Returns role -> pending task count. Use this to see where work is piling up and decide where to add capacity or hand off.')]
class ListRoleQueuesTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $queues = app(RedisStatusService::class)->getQueueCounts();

        // Sort by depth desc so the busiest queue is first
        usort($queues, fn ($a, $b) => $b['count'] <=> $a['count']);

        return Response::structured([
            'queues' => $queues,
            'total'  => array_sum(array_column($queues, 'count')),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
