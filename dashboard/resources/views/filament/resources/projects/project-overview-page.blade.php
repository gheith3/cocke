{{-- wire:poll.60s fires refreshStats() only — all heavy DB queries live there.
     Reverb events call onActivity() which does zero DB queries (payload inject + 1 Redis HGETALL). --}}
<div class="space-y-6 p-2" wire:poll.60000ms="refreshStats">

    {{-- ── Section 1: Top KPI strip ───────────────────────────────────────── --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @php
            $kpis = [
                ['Total Tasks',      $taskStats['total'],      'gray',    'heroicon-o-rectangle-stack'],
                ['Open',             $taskStats['open'],       'info',    'heroicon-o-play'],
                ['Completed',        $taskStats['completed'],  'success', 'heroicon-o-check-circle'],
                ['Blocked',          $taskStats['blocked'],    'danger',  'heroicon-o-no-symbol'],
                ['Pending Updates',  $pendingUpdates,          'warning', 'heroicon-o-chat-bubble-left-right'],
                ['Activity Events',  $activityStats['total'],  'primary', 'heroicon-o-bolt'],
            ];
        @endphp
        @foreach ($kpis as [$label, $value, $color, $icon])
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ $label }}</span>
                    <x-filament::icon :icon="$icon" class="h-4 w-4 text-{{ $color }}-500" />
                </div>
                <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    {{-- ── Section 2: Health strip ─────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        @php
            $successPct = $skillStats['success_rate'] !== null
                ? round($skillStats['success_rate'] * 100) . '%'
                : '—';
            $health = [
                ['Bugs',          $taskStats['bugs'],                                                    'warning', 'heroicon-o-bug-ant'],
                ['Est. Hours',    number_format($taskStats['estimated_hours'], 1) . 'h',                'gray',    'heroicon-o-clock'],
                ['Actual Hours',  number_format($taskStats['actual_hours'], 1) . 'h',                   'gray',    'heroicon-o-clock'],
                ['Handoffs',      $handoffStats['total'] . ' (' . $handoffStats['pending'] . ' open)',   'warning', 'heroicon-o-arrow-right-on-rectangle'],
                ['Reviews',       $reviewStats['total'] . ' (' . $reviewStats['approved'] . ' ✓)',        'success', 'heroicon-o-magnifying-glass-circle'],
                ['Skills Loaded', $skillStats['total_fetches'] . ' (' . $skillStats['distinct_skills'] . ' unique · ' . $successPct . ' ✓)', 'primary', 'heroicon-o-academic-cap'],
            ];
        @endphp
        @foreach ($health as [$label, $value, $color, $icon])
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">{{ $label }}</span>
                    <x-filament::icon :icon="$icon" class="h-4 w-4 text-{{ $color }}-500" />
                </div>
                <div class="mt-2 text-lg font-semibold text-gray-900 dark:text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    {{-- ── Section 3: Agent live-state banner (updates on every Reverb event via hotState) --}}
    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
        <x-filament::icon icon="heroicon-o-cpu-chip" class="h-5 w-5 text-primary-500 shrink-0" />
        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Agent</span>

        {{-- DB-sourced: agent_status enum badge --}}
        @if ($project->agent_status)
            <x-filament::badge color="primary">{{ $project->agent_status->getLabel() }}</x-filament::badge>
        @endif

        {{-- Redis hot-state: current phase & role (updates on every Reverb event, 0 DB) --}}
        @if (!empty($hotState['phase']))
            <span class="text-xs text-gray-500">
                Phase: <strong class="text-gray-900 dark:text-white">{{ $hotState['phase'] }}</strong>
            </span>
        @elseif ($project->current_phase)
            <span class="text-xs text-gray-500">
                Phase: <strong class="text-gray-900 dark:text-white">{{ $project->current_phase }}</strong>
            </span>
        @endif

        @if (!empty($hotState['role']))
            <x-filament::badge color="info">{{ $hotState['role'] }}</x-filament::badge>
        @elseif ($project->current_role)
            <x-filament::badge color="info">{{ $project->current_role }}</x-filament::badge>
        @endif

        {{-- Last event from Redis hot-state --}}
        @if (!empty($hotState['last_event']))
            <span class="font-mono text-xs text-gray-400">{{ $hotState['last_event'] }}</span>
        @endif
        @if (!empty($hotState['message']))
            <span class="truncate text-xs text-gray-500 max-w-xs" title="{{ $hotState['message'] }}">
                {{ \Illuminate\Support\Str::limit($hotState['message'], 70) }}
            </span>
        @endif
        @if (!empty($hotState['ts']))
            <span class="ml-auto text-xs text-gray-400 shrink-0">
                {{ \Illuminate\Support\Carbon::parse($hotState['ts'])->diffForHumans() }}
            </span>
        @endif

        {{-- Static deadline from DB (only refreshes on 60s poll) --}}
        @if ($project->deadline)
            <span class="ml-2 text-xs {{ $project->deadline->isPast() ? 'font-semibold text-danger-600' : 'text-gray-500' }} shrink-0">
                Deadline: {{ $project->deadline->format('M j, Y') }} ({{ $project->deadline->diffForHumans() }})
            </span>
        @endif
    </div>

    {{-- ── Section 4: Task breakdown + Time by role ─────────────────────── --}}
    <div class="grid gap-6 lg:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Tasks by Status</h3>
            @if (empty($tasksByStatus))
                <p class="text-sm text-gray-500">No tasks yet.</p>
            @else
                @php $totalTasks = max($taskStats['total'], 1); @endphp
                <div class="space-y-3">
                    @foreach ($tasksByStatus as $status => $count)
                        @php $enum = \App\Enums\TaskStatus::tryFrom($status); @endphp
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <x-filament::badge :color="$enum?->getColor() ?? 'gray'">
                                    {{ $enum?->getLabel() ?? $status }}
                                </x-filament::badge>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ round($count / $totalTasks * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Tasks by Role</h3>
            @if (empty($tasksByRole))
                <p class="text-sm text-gray-500">No assignments yet.</p>
            @else
                @php $totalTasks = max($taskStats['total'], 1); @endphp
                <div class="space-y-3">
                    @foreach ($tasksByRole as $role => $count)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-700 dark:text-gray-300">
                                    {{ str_replace('-', ' ', ucwords($role ?? 'Unassigned', '-')) }}
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-1.5 rounded-full bg-info-500" style="width: {{ round($count / $totalTasks * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Time Logged by Role</h3>
            @if (empty($hoursByRole))
                <p class="text-sm text-gray-500">No time logged yet.</p>
            @else
                @php $maxHours = max(array_values($hoursByRole)); @endphp
                <div class="space-y-3">
                    @foreach ($hoursByRole as $role => $hours)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-700 dark:text-gray-300">
                                    {{ str_replace('-', ' ', ucwords($role ?? 'Unknown', '-')) }}
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ number_format((float)$hours, 1) }}h</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-1.5 rounded-full bg-success-500" style="width: {{ $maxHours > 0 ? round($hours / $maxHours * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    {{-- ── Section 5: Milestones + Decisions ─────────────────────────────── --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Upcoming Milestones</h3>
            @if (empty($upcomingMilestones))
                <p class="text-sm text-gray-500">No milestones planned.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($upcomingMilestones as $m)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $m['name'] }}</div>
                                    <div class="mt-0.5 flex items-center gap-2 text-xs text-gray-500">
                                        @if ($m['target_date'])
                                            <span class="{{ $m['target_past'] ? 'font-semibold text-danger-600' : '' }}">
                                                {{ \Illuminate\Support\Carbon::parse($m['target_date'])->format('M j, Y') }}
                                            </span>
                                        @endif
                                        @if ($m['owner_role'])
                                            <span>· {{ $m['owner_role'] }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if ($m['statusLabel'])
                                    <x-filament::badge :color="$m['statusColor'] ?? 'gray'" class="shrink-0">
                                        {{ $m['statusLabel'] }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Recent Decisions</h3>
            @if (empty($recentDecisions))
                <p class="text-sm text-gray-500">No decisions logged.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($recentDecisions as $d)
                        <li class="py-3">
                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                {{ \Illuminate\Support\Str::limit($d['decision'], 100) }}
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                @if ($d['decided_by_role'])
                                    <span>{{ str_replace('-', ' ', ucwords($d['decided_by_role'], '-')) }}</span>
                                @endif
                                @if ($d['decided_at'])
                                    <span>· {{ $d['decided_at'] }}</span>
                                @endif
                                @if ($d['impactLabel'])
                                    <x-filament::badge :color="$d['impactColor'] ?? 'gray'" size="xs">
                                        {{ $d['impactLabel'] }}
                                    </x-filament::badge>
                                @endif
                                @if ($d['statusLabel'])
                                    <x-filament::badge :color="$d['statusColor'] ?? 'gray'" size="xs">
                                        {{ $d['statusLabel'] }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

    </div>

    {{-- ── Section 6: Owner updates + Handoffs ───────────────────────────── --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 flex items-center gap-2 text-base font-semibold text-gray-900 dark:text-white">
                Owner Updates
                @if ($pendingUpdates > 0)
                    <x-filament::badge color="warning">{{ $pendingUpdates }} open</x-filament::badge>
                @endif
            </h3>
            @if (empty($recentUpdates))
                <p class="text-sm text-gray-500">No owner updates yet.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($recentUpdates as $u)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $u['title'] }}</div>
                                    <div class="mt-0.5 flex items-center gap-2 text-xs text-gray-500">
                                        @if ($u['kind']) <span>{{ $u['kind'] }}</span> @endif
                                        <span>· {{ $u['age'] }}</span>
                                    </div>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-1">
                                    @if ($u['statusLabel'])
                                        <x-filament::badge :color="$u['statusColor'] ?? 'gray'">{{ $u['statusLabel'] }}</x-filament::badge>
                                    @endif
                                    @if ($u['priorityLabel'])
                                        <x-filament::badge :color="$u['priorityColor'] ?? 'gray'" size="xs">{{ $u['priorityLabel'] }}</x-filament::badge>
                                    @endif
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 flex items-center gap-2 text-base font-semibold text-gray-900 dark:text-white">
                Recent Handoffs
                @if ($handoffStats['pending'] > 0)
                    <x-filament::badge color="warning">{{ $handoffStats['pending'] }} pending</x-filament::badge>
                @endif
            </h3>
            @if (empty($recentHandoffs))
                <p class="text-sm text-gray-500">No handoffs yet.</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($recentHandoffs as $h)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    @if ($h['task_title'])
                                        <div class="mb-1 truncate text-xs text-gray-500">{{ $h['task_title'] }}</div>
                                    @endif
                                    <div class="flex items-center gap-2 text-sm">
                                        <x-filament::badge color="gray">{{ $h['from_role'] }}</x-filament::badge>
                                        <x-filament::icon icon="heroicon-o-arrow-right" class="h-3 w-3 text-gray-400 shrink-0" />
                                        <x-filament::badge color="info">{{ $h['to_role'] }}</x-filament::badge>
                                    </div>
                                    @if ($h['expected_deliverable'])
                                        <div class="mt-1 truncate text-xs text-gray-500">
                                            {{ \Illuminate\Support\Str::limit($h['expected_deliverable'], 60) }}
                                        </div>
                                    @endif
                                </div>
                                @if ($h['statusLabel'])
                                    <x-filament::badge :color="$h['statusColor'] ?? 'gray'" class="shrink-0">
                                        {{ $h['statusLabel'] }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

    </div>

    {{-- ── Section 6b: Skills Applied (NEW) ───────────────────────────────── --}}
    {{-- Which agent skill recipes have been loaded on this project, by whom,
         and how often. Updates instantly on every skill_used Reverb event
         emitted by the get-skill-tool MCP call. --}}
    <div class="grid gap-6 lg:grid-cols-3">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="flex items-center gap-2 text-base font-semibold text-gray-900 dark:text-white">
                    <x-filament::icon icon="heroicon-o-academic-cap" class="h-5 w-5 text-primary-500" />
                    Top Skills Applied
                </h3>
                <span class="text-xs text-gray-400">
                    {{ $skillStats['total_fetches'] }} fetches · {{ $skillStats['distinct_skills'] }} unique
                    @if ($skillStats['success_rate'] !== null)
                        · {{ round($skillStats['success_rate'] * 100) }}% success
                    @endif
                </span>
            </div>
            @if (empty($topSkills))
                <p class="text-sm text-gray-500">No skills loaded yet — agents will populate this as they pick up tasks.</p>
            @else
                @php $maxFetch = max(array_column($topSkills, 'fetches')); @endphp
                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($topSkills as $sk)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="truncate text-sm font-medium text-gray-900 dark:text-white" title="{{ $sk['slug'] }}">
                                            {{ $sk['name'] }}
                                        </span>
                                        @if ($sk['category'])
                                            <x-filament::badge color="info" size="xs">{{ $sk['category'] }}</x-filament::badge>
                                        @endif
                                        @if ($sk['role'])
                                            <x-filament::badge color="gray" size="xs">{{ $sk['role'] }}</x-filament::badge>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex items-center gap-2 text-xs text-gray-500">
                                        <span class="font-mono">{{ $sk['slug'] }}</span>
                                        @if ($sk['last_used'])
                                            <span>· {{ $sk['last_used'] }}</span>
                                        @endif
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                        <div class="h-1.5 rounded-full bg-primary-500"
                                             style="width: {{ $maxFetch > 0 ? round($sk['fetches'] / $maxFetch * 100) : 0 }}%"></div>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ $sk['fetches'] }}</div>
                                    <div class="text-xs text-gray-500">fetches</div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Skills by Category</h3>
                @if (empty($skillsByCategory))
                    <p class="text-sm text-gray-500">No data yet.</p>
                @else
                    @php $maxCat = max(array_values($skillsByCategory)); @endphp
                    <div class="space-y-3">
                        @foreach ($skillsByCategory as $cat => $count)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ $cat }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                    <div class="h-1.5 rounded-full bg-info-500"
                                         style="width: {{ $maxCat > 0 ? round($count / $maxCat * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Skills by Role</h3>
                @if (empty($skillsByRole))
                    <p class="text-sm text-gray-500">No data yet.</p>
                @else
                    @php $maxRole = max(array_values($skillsByRole)); @endphp
                    <div class="space-y-3">
                        @foreach ($skillsByRole as $role => $count)
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="truncate text-xs text-gray-700 dark:text-gray-300">{{ $role }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                    <div class="h-1.5 rounded-full bg-success-500"
                                         style="width: {{ $maxRole > 0 ? round($count / $maxRole * 100) : 0 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ── Section 7: Live Activity Feed ──────────────────────────────────── --}}
    {{-- $activities is a Livewire public property. onActivity() prepends new events
         from the Reverb payload directly — zero DB queries. --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                Agent Activity Feed
                <span class="ml-2 text-xs font-normal text-gray-500">
                    {{ count($activities) }} shown · {{ $activityStats['total'] }} total
                </span>
            </h3>
            <span class="text-xs text-gray-400">Live via Reverb · DB sync every 60s</span>
        </div>

        <div class="max-h-[28rem] space-y-2 overflow-y-auto pr-1">
            @forelse ($activities as $i => $a)
                <div class="flex items-start gap-3 rounded-lg border bg-gray-50 dark:bg-gray-800/50 p-3
                    {{ $i === 0 ? 'border-primary-200 dark:border-primary-800 border-l-4 border-l-primary-500' : 'border-gray-100 dark:border-gray-800' }}">
                    <div class="mt-0.5 shrink-0">
                        <span class="inline-flex items-center rounded-md bg-white px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-300 dark:bg-gray-900 dark:text-gray-300 dark:ring-gray-700">
                            {{ $a['role'] }}
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $a['message'] }}</p>
                        <p class="mt-0.5 text-xs text-gray-500">
                            <span class="font-mono">{{ $a['event_type'] }}</span>
                            · {{ \Illuminate\Support\Carbon::parse($a['occurred_at'])->diffForHumans() }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-sm italic text-gray-400">
                    No activity yet. Events appear here in real time as agents work.
                </div>
            @endforelse
        </div>
    </div>

    {{-- ── Section 8: Activity breakdown ──────────────────────────────────── --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Activity by Role</h3>
            @if (empty($activityStats['roles']))
                <p class="text-sm text-gray-500">No data yet.</p>
            @else
                @php $maxAct = max(array_values($activityStats['roles'])); @endphp
                <div class="space-y-3">
                    @foreach ($activityStats['roles'] as $role => $count)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <span class="truncate text-gray-700 dark:text-gray-300">{{ $role }}</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ $maxAct > 0 ? round($count / $maxAct * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Activity by Event Type</h3>
            @if (empty($activityStats['by_event']))
                <p class="text-sm text-gray-500">No data yet.</p>
            @else
                @php $maxEvt = max(array_values($activityStats['by_event'])); @endphp
                <div class="space-y-3">
                    @foreach ($activityStats['by_event'] as $eventType => $count)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-mono text-xs text-gray-700 dark:text-gray-300">{{ $eventType }}</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-1.5 rounded-full bg-success-500" style="width: {{ $maxEvt > 0 ? round($count / $maxEvt * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

</div>
