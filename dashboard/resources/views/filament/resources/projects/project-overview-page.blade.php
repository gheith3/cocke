<div class="space-y-6 p-2">

    {{-- Top KPI strip --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
        @php
            $cards = [
                ['Total Tasks',      $stats['total_tasks'],     'gray',    'heroicon-o-rectangle-stack'],
                ['Open',             $stats['open_tasks'],      'info',    'heroicon-o-play'],
                ['Completed',        $stats['completed_tasks'], 'success', 'heroicon-o-check-circle'],
                ['Blocked',          $stats['blocked_tasks'],   'danger',  'heroicon-o-no-symbol'],
                ['Bugs',             $stats['bugs'],            'warning', 'heroicon-o-bug-ant'],
                ['Est. Hours',       number_format($stats['estimated_hours'], 1), 'gray', 'heroicon-o-clock'],
                ['Actual Hours',     number_format($stats['actual_hours'], 1),    'gray', 'heroicon-o-clock'],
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

    {{-- Two-column breakdown --}}
    <div class="grid gap-6 lg:grid-cols-2">

        {{-- Tasks by status --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Tasks by Status</h3>
            @if (empty($tasksByStatus))
                <p class="text-sm text-gray-500">No tasks yet.</p>
            @else
                <div class="space-y-2">
                    @foreach ($tasksByStatus as $status => $count)
                        @php $enum = \App\Enums\TaskStatus::tryFrom($status); @endphp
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

        {{-- Tasks by role --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Tasks by Role</h3>
            @if (empty($tasksByRole))
                <p class="text-sm text-gray-500">No assignments yet.</p>
            @else
                <div class="space-y-2">
                    @foreach ($tasksByRole as $role => $count)
                        @php $enum = \App\Enums\Role::tryFrom($role); @endphp
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-700 dark:text-gray-300">
                                {{ $enum?->getLabel() ?? str_replace('-', ' ', ucwords($role, '-')) }}
                            </span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Upcoming milestones & recent decisions --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Upcoming Milestones</h3>
            @if ($upcomingMilestones->isEmpty())
                <p class="text-sm text-gray-500">No milestones planned.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($upcomingMilestones as $m)
                        <li class="flex items-center justify-between text-sm">
                            <div>
                                <div class="font-medium text-gray-900 dark:text-white">{{ $m->name }}</div>
                                @if ($m->target_date)
                                    <div class="text-xs text-gray-500">{{ $m->target_date->format('M j, Y') }}</div>
                                @endif
                            </div>
                            @if ($m->status)
                                <x-filament::badge :color="$m->status->getColor() ?? 'gray'">
                                    {{ $m->status->getLabel() }}
                                </x-filament::badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Recent Decisions</h3>
            @if ($recentDecisions->isEmpty())
                <p class="text-sm text-gray-500">No decisions logged.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($recentDecisions as $d)
                        <li class="text-sm">
                            <div class="font-medium text-gray-900 dark:text-white">{{ \Illuminate\Support\Str::limit($d->decision, 90) }}</div>
                            <div class="mt-1 flex items-center gap-2 text-xs text-gray-500">
                                @if ($d->decided_by_role)
                                    <span>{{ str_replace('-', ' ', ucwords($d->decided_by_role, '-')) }}</span>
                                @endif
                                @if ($d->decided_at)
                                    <span>· {{ $d->decided_at->format('M j, Y') }}</span>
                                @endif
                                @if ($d->impact)
                                    <x-filament::badge :color="$d->impact->getColor() ?? 'gray'" size="xs">
                                        {{ $d->impact->getLabel() }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

</div>
