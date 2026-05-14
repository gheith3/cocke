<?php

namespace App\Filament\Widgets;

use App\Models\MetricsSnapshot;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class MetricsLineChart extends ChartWidget
{
    protected ?string $heading = 'System Metrics (Last 48h)';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public ?string $filter = 'cpu_pct';

    protected function getFilters(): ?array
    {
        return [
            'cpu_pct'     => 'CPU %',
            'memory_mb'   => 'Memory (MB)',
            'connections' => 'Connections',
            'latency_ms'  => 'Latency (ms)',
        ];
    }

    protected function getData(): array
    {
        $metric = $this->filter ?? 'cpu_pct';
        $since = now()->subHours(48);

        $rows = MetricsSnapshot::query()
            ->select('source', DB::raw("date_trunc('hour', captured_at) as bucket"), DB::raw('AVG(value) as avg_value'))
            ->where('metric', $metric)
            ->where('captured_at', '>=', $since)
            ->groupBy('source', 'bucket')
            ->orderBy('bucket')
            ->get();

        $buckets = $rows->pluck('bucket')->unique()->sort()->values();
        $sources = $rows->pluck('source')->unique()->sort()->values();

        $colors = [
            'docker'   => '#3b82f6',
            'postgres' => '#22c55e',
            'redis'    => '#ef4444',
            'qdrant'   => '#a855f7',
        ];

        $datasets = $sources->map(function ($source) use ($rows, $buckets, $colors) {
            $bySource = $rows->where('source', $source)->keyBy(fn ($r) => (string) $r->bucket);
            return [
                'label' => ucfirst($source),
                'data' => $buckets->map(fn ($b) => round((float) ($bySource[(string) $b]->avg_value ?? 0), 2))->toArray(),
                'borderColor' => $colors[$source] ?? '#6b7280',
                'backgroundColor' => ($colors[$source] ?? '#6b7280') . '33',
                'tension' => 0.3,
                'fill' => false,
            ];
        })->toArray();

        return [
            'datasets' => $datasets,
            'labels' => $buckets->map(fn ($b) => \Carbon\Carbon::parse($b)->format('M j H:i'))->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
