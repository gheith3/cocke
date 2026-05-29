<div class="min-h-screen flex flex-col">
    <livewire:website.components.navbar />

    <main class="flex-1">
        {{-- Page Header --}}
        <section class="relative py-24 bg-coke-background overflow-hidden">
            <div class="absolute inset-0">
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-coke-primary/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight">
                    Our <span class="text-coke-primary">Drinks</span>
                </h1>
                <p class="mt-6 text-xl text-coke-muted max-w-2xl mx-auto">
                    Explore our full range of refreshing Coca-Cola beverages. From classic to zero sugar, find your perfect match.
                </p>
            </div>
        </section>

        {{-- Drinks Grid --}}
        <section class="py-16 bg-coke-surface border-y border-coke-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if ($drinks->isEmpty())
                    <div class="text-center py-20">
                        <div class="w-20 h-20 rounded-full bg-coke-primary/10 flex items-center justify-center mx-auto mb-6">
                            <svg class="w-10 h-10 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-white">No drinks available</h3>
                        <p class="text-coke-muted mt-2">Check back soon for our refreshing lineup.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        @foreach ($drinks as $drink)
                            <a href="{{ route('drink.detail', $drink->slug) }}" class="group">
                                <div class="bg-coke-background border border-coke-border rounded-2xl overflow-hidden hover:border-coke-primary/50 transition-all hover:-translate-y-2 h-full">
                                    <div class="h-56 bg-gradient-to-br from-coke-primary/20 to-coke-primary/5 flex items-center justify-center relative overflow-hidden">
                                        <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition-opacity bg-coke-primary/10"></div>
                                        <div class="w-24 h-24 rounded-full bg-coke-primary/10 flex items-center justify-center group-hover:scale-110 transition-transform relative z-10">
                                            <svg class="w-12 h-12 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="p-6">
                                        <h3 class="text-white font-bold text-xl group-hover:text-coke-primary transition-colors">{{ $drink->name }}</h3>
                                        <p class="text-coke-muted text-sm mt-3 line-clamp-2">{{ $drink->description }}</p>
                                        
                                        <div class="mt-6 flex items-center gap-6 text-sm text-coke-muted">
                                            <span class="flex items-center gap-2">
                                                <svg class="w-4 h-4 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                                                </svg>
                                                {{ $drink->calories }} calories
                                            </span>
                                            <span class="flex items-center gap-2">
                                                <svg class="w-4 h-4 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                </svg>
                                                {{ $drink->caffeine }}mg caffeine
                                            </span>
                                        </div>

                                        @if ($drink->ingredients->count() > 0)
                                            <div class="mt-4 flex flex-wrap gap-2">
                                                @foreach ($drink->ingredients->take(3) as $ingredient)
                                                    <span class="px-3 py-1 rounded-full bg-coke-primary/10 text-coke-primary text-xs font-medium">
                                                        {{ $ingredient->name }}
                                                    </span>
                                                @endforeach
                                                @if ($drink->ingredients->count() > 3)
                                                    <span class="px-3 py-1 rounded-full bg-coke-border text-coke-muted text-xs">
                                                        +{{ $drink->ingredients->count() - 3 }} more
                                                    </span>
                                                @endif
                                            </div>
                                        @endif

                                        <div class="mt-6 flex items-center text-coke-primary font-semibold text-sm group-hover:gap-3 transition-all gap-2">
                                            View Details
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                            </svg>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </main>

    <livewire:website.components.footer />
</div>
