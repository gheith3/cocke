<div class="p-2">

    @if ($events->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-12 text-center dark:border-gray-700 dark:bg-gray-900">
            <x-filament::icon icon="heroicon-o-clock" class="mx-auto h-12 w-12 text-gray-400" />
            <p class="mt-4 text-sm text-gray-500">No task events recorded yet.</p>
            <p class="mt-1 text-xs text-gray-400">Events are logged automatically when tasks change status.</p>
        </div>
    @else
        <div class="space-y-8">
            @foreach ($events as $date => $dayEvents)
                <div>
                    <div class="mb-3 flex items-center gap-3">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700 dark:text-gray-300">
                            {{ \Carbon\Carbon::parse($date)->format('l, F j, Y') }}
                        </h3>
                        <div class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></div>
                        <span class="text-xs text-gray-500">{{ $dayEvents->count() }} events</span>
                    </div>

                    <ol class="relative ml-3 space-y-4 border-l-2 border-gray-200 pl-6 dark:border-gray-700">
                        @foreach ($dayEvents as $event)
                            @php
                                $type = $event->event_type;
                                $color = $type?->getColor() ?? 'gray';
                                $icon = $type?->getIcon() ?? 'heroicon-o-bolt';
                                $label = $type?->getLabel() ?? $event->event_type?->value;
                            @endphp

                            <li class="relative">
                                <span class="absolute -left-[33px] flex h-6 w-6 items-center justify-center rounded-full bg-{{ $color }}-100 ring-4 ring-white dark:bg-{{ $color }}-900 dark:ring-gray-900">
                                    <x-filament::icon :icon="$icon" class="h-3.5 w-3.5 text-{{ $color }}-600 dark:text-{{ $color }}-400" />
                                </span>

                                <div class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                                <x-filament::badge :color="$color">{{ $label }}</x-filament::badge>
                                                @if ($event->actor_role)
                                                    <span class="text-xs text-gray-500">
                                                        by {{ str_replace('-', ' ', ucwords($event->actor_role, '-')) }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($event->task)
                                                <a href="{{ route('filament.admin.resources.tasks.edit', $event->task) }}"
                                                   class="mt-1 block truncate text-sm font-medium text-primary-600 hover:underline dark:text-primary-400">
                                                    {{ $event->task->title }}
                                                </a>
                                            @endif
                                            @if (! empty($event->payload))
                                                <details class="mt-2">
                                                    <summary class="cursor-pointer text-xs text-gray-500 hover:text-gray-700">payload</summary>
                                                    <pre class="mt-1 overflow-x-auto rounded bg-gray-50 p-2 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ json_encode($event->payload, JSON_PRETTY_PRINT) }}</pre>
                                                </details>
                                            @endif
                                        </div>
                                        <span class="shrink-0 text-xs text-gray-400">
                                            {{ $event->occurred_at?->format('H:i') }}
                                        </span>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    @endif

</div>
