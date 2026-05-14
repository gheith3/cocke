<div class="space-y-6 p-2">

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @php
            $cards = [
                ['Projects',         $stats['total_projects'],                       'gray',    'heroicon-o-briefcase'],
                ['Active',           $stats['active_projects'],                      'info',    'heroicon-o-play'],
                ['Launched',         $stats['launched'],                             'success', 'heroicon-o-rocket-launch'],
                ['Contract Value',   '$' . number_format($stats['contract_value']),  'gray',    'heroicon-o-banknotes'],
                ['Total Budget',     '$' . number_format($stats['total_budget']),    'gray',    'heroicon-o-currency-dollar'],
            ];
        @endphp

        @foreach ($cards as [$label, $value, $color, $icon])
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ $label }}</span>
                    <x-filament::icon :icon="$icon" class="h-4 w-4 text-{{ $color }}-500" />
                </div>
                <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Tasks Across All Projects</h3>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach ([
                ['Total', $taskStats['total'], 'gray'],
                ['Open', $taskStats['open'], 'info'],
                ['Completed', $taskStats['completed'], 'success'],
                ['Blocked', $taskStats['blocked'], 'danger'],
            ] as [$l, $v, $c])
                <div class="text-center">
                    <div class="text-3xl font-semibold text-{{ $c }}-600 dark:text-{{ $c }}-400">{{ $v }}</div>
                    <div class="mt-1 text-xs uppercase text-gray-500">{{ $l }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Projects by Status</h3>
            @if (empty($projectsByStatus))
                <p class="text-sm text-gray-500">No projects yet.</p>
            @else
                <div class="space-y-2">
                    @foreach ($projectsByStatus as $status => $count)
                        @php $enum = \App\Enums\ProjectStatus::tryFrom($status); @endphp
                        <div class="flex items-center justify-between text-sm">
                            <x-filament::badge :color="$enum?->getColor() ?? 'gray'">
                                {{ $enum?->getLabel() ?? $status }}
                            </x-filament::badge>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Recent Projects</h3>
            @if ($recentProjects->isEmpty())
                <p class="text-sm text-gray-500">No projects yet.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($recentProjects as $p)
                        <li class="flex items-center justify-between text-sm">
                            <div>
                                <a href="{{ route('filament.admin.resources.projects.view', $p) }}"
                                   class="font-medium text-primary-600 hover:underline dark:text-primary-400">
                                    {{ $p->name }}
                                </a>
                                @if ($p->deadline)
                                    <div class="text-xs text-gray-500">Due {{ $p->deadline->format('M j, Y') }}</div>
                                @endif
                            </div>
                            @if ($p->status)
                                <x-filament::badge :color="$p->status->getColor() ?? 'gray'">
                                    {{ $p->status->getLabel() }}
                                </x-filament::badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

</div>
