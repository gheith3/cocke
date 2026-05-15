<?php

namespace App\Mcp\Tools;

use App\Services\RedisStatusService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Read all Fahim metric counters from Redis (fahim:metric:*). Returns a map of metric name -> value: e.g. tasks:completed:today, bugs:open, activity:total, activity:project:<id>. Use this to track velocity and load.')]
class GetMetricsTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $metrics = app(RedisStatusService::class)->getMetrics();

        $prefix = $request->get('prefix');
        if ($prefix) {
            $p = (string) $prefix;
            $metrics = array_filter(
                $metrics,
                fn ($k) => str_starts_with($k, $p),
                ARRAY_FILTER_USE_KEY
            );
        }

        ksort($metrics);

        return Response::structured([
            'metrics' => $metrics,
            'count'   => count($metrics),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'prefix' => $schema->string()->description('Optional prefix filter (after stripping fahim:metric:), e.g. "tasks:" or "activity:".'),
        ];
    }
}
