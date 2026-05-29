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
                    Our <span class="text-coke-primary">Ingredients</span>
                </h1>
                <p class="mt-6 text-xl text-coke-muted max-w-2xl mx-auto">
                    We believe in transparency. Learn about every ingredient that goes into making our refreshing beverages.
                </p>
            </div>
        </section>

        {{-- Ingredients Grid --}}
        <section class="py-16 bg-coke-surface border-y border-coke-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                @if ($ingredients->isEmpty())
                    <div class="text-center py-20">
                        <div class="w-20 h-20 rounded-full bg-coke-primary/10 flex items-center justify-center mx-auto mb-6">
                            <svg class="w-10 h-10 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-white">No ingredients listed</h3>
                        <p class="text-coke-muted mt-2">Ingredient information will be available soon.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @foreach ($ingredients as $ingredient)
                            <div class="bg-coke-background border border-coke-border rounded-xl p-8 hover:border-coke-primary/30 transition-all">
                                <div class="flex items-start gap-5">
                                    <div class="w-14 h-14 rounded-xl bg-coke-primary/10 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-7 h-7 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="text-white font-bold text-lg">{{ $ingredient->name }}</h3>
                                        <p class="text-coke-muted mt-2 leading-relaxed">{{ $ingredient->description }}</p>
                                        
                                        @if ($ingredient->benefits)
                                            <div class="mt-4 p-4 rounded-lg bg-coke-primary/5 border border-coke-primary/10">
                                                <div class="flex items-center gap-2 text-coke-primary text-sm font-semibold mb-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    Benefits
                                                </div>
                                                <p class="text-coke-muted text-sm">{{ $ingredient->benefits }}</p>
                                            </div>
                                        @endif

                                        @if ($ingredient->drinks->count() > 0)
                                            <div class="mt-4">
                                                <p class="text-coke-muted text-xs mb-2">Found in:</p>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($ingredient->drinks as $drink)
                                                        <a href="{{ route('drink.detail', $drink->slug) }}" 
                                                           class="px-3 py-1 rounded-full bg-coke-primary/10 text-coke-primary text-xs font-medium hover:bg-coke-primary/20 transition-colors">
                                                            {{ $drink->name }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </main>

    <livewire:website.components.footer />
</div>
