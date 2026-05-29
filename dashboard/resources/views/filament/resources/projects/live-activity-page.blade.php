<div class="space-y-6 p-2"
     x-data="{ atBottom: true }"
     x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight; })"
     wire:poll.10s="$refresh"
>

    {{-- Top stats strip --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Total Events</span>
                <x-filament::icon icon="heroicon-o-bolt" class="h-4 w-4 text-primary-500" />
            </div>
            <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ $stats['total'] }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Active Roles</span>
                <x-filament::icon icon="heroicon-o-users" class="h-4 w-4 text-info-500" />
            </div>
            <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ count($stats['roles']) }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Event Types</span>
                <x-filament::icon icon="heroicon-o-tag" class="h-4 w-4 text-success-500" />
            </div>
            <div class="mt-2 text-2xl font-semibold text-gray-900 dark:text-white">{{ count($stats['by_event']) }}</div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase text-gray-500 dark:text-gray-400">Current Phase</span>
                <x-filament::icon icon="heroicon-o-map-pin" class="h-4 w-4 text-warning-500" />
            </div>
            <div class="mt-2 text-lg font-semibold text-gray-900 dark:text-white truncate">
                {{ $project->current_phase ?? 'Not started' }}
            </div>
        </div>
    </div>

    {{-- Activity feed --}}
    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Agent Activity Feed</h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">Live via Reverb · Fallback polling 10s</span>
        </div>

        <div class="space-y-3 max-h-[32rem] overflow-y-auto pr-2">
            @forelse ($activities as $a)
                <div class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3"
                     @if ($loop->first) style="border-left: 4px solid var(--c-primary-500);" @endif
                >
                    <div class="mt-0.5 flex-shrink-0">
                        <span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10 dark:bg-gray-800 dark:text-gray-300">
                            {{ $a['role'] }}
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">
                            {{ $a['message'] }}
                        </p>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ $a['event_type'] }} · {{ \Illuminate\Support\Carbon::parse($a['occurred_at'])->diffForHumans() }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="text-sm text-gray-500 dark:text-gray-400 italic">
                    No activity yet. When agents start working, events will appear here in real time.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Breakdown panels --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Activity by Role</h3>
            @if (empty($stats['roles']))
                <p class="text-sm text-gray-500">No data yet.</p>
            @else
                <div class="space-y-2">
                    @foreach ($stats['roles'] as $role => $count)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ $role }}</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                            <div class="h-2 rounded-full bg-primary-500">
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
            <h3 class="mb-4 text-base font-semibold text-gray-900 dark:text-white">Activity by Event Type</h3>
            @if (empty($stats['by_event']))
                <p class="text-sm text-gray-500">No data yet.</p>
            @else
                <div class="space-y-2">
                    @foreach ($stats['by_event'] as $eventType => $count)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-700 dark:text-gray-300">{{ $eventType }}</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $count }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800">
                            <div class="h-2 rounded-full bg-success-500">
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
