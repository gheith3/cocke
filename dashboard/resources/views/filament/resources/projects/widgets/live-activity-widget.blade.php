<x-filament-widgets::widget class="fi-wi-live-activity">
    <x-filament::section heading="Live Agent Activity" icon="heroicon-o-bolt" :collapsible="true">
        <div class="space-y-3 max-h-96 overflow-y-auto pr-2"
             wire:poll.10s="loadActivities"
             x-data="{ atBottom: true }"
             x-init="$el.scrollTop = $el.scrollHeight; $watch('atBottom', v => { if(v) $el.scrollTop = $el.scrollHeight; })">
            @forelse ($activities as $a)
                <div class="flex items-start gap-3 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3"
                     x-data="{ ts: '{{ $a['occurred_at'] }}' }"
                     :class="{ 'border-l-4 border-l-primary-500': $loop->first }"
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
    </x-filament::section>
</x-filament-widgets::widget>
