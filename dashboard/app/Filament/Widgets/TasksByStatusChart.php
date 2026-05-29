<?php

namespace App\Filament\Widgets;

use App\Enums\TaskStatus;
use App\Models\Task;
use Filament\Widgets\ChartWidget;

class TasksByStatusChart extends ChartWidget
{
    protected ?string $heading = 'Tasks by Status';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $counts = Task::query()
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $labels = [];
        $values = [];
        $colors = [];

        $colorMap = [
            'gray'    => '#9ca3af',
            'info'    => '#3b82f6',
            'danger'  => '#ef4444',
            'warning' => '#f59e0b',
            'success' => '#22c55e',
        ];

        foreach (TaskStatus::cases() as $status) {
            $labels[] = $status->getLabel();
            $values[] = (int) ($counts[$status->value] ?? 0);
            $colors[] = $colorMap[$status->getColor()] ?? '#9ca3af';
        }

        return [
            'datasets' => [[
                'label' => 'Tasks',
                'data' => $values,
                'backgroundColor' => $colors,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
