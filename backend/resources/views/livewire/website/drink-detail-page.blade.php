<div class="min-h-screen flex flex-col">
    <livewire:website.components.navbar />

    <main class="flex-1">
        {{-- Drink Hero --}}
        <section class="relative py-20 bg-coke-background overflow-hidden">
            <div class="absolute inset-0">
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-coke-primary/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <a href="{{ route('drinks') }}" class="inline-flex items-center gap-2 text-coke-muted hover:text-coke-primary transition-colors mb-8">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back to Drinks
                </a>

                <div class="grid lg:grid-cols-2 gap-12 items-center">
                    {{-- Drink Image/Icon --}}
                    <div class="flex items-center justify-center">
                        <div class="w-64 h-64 sm:w-80 sm:h-80 rounded-full bg-gradient-to-br from-coke-primary/20 to-coke-primary/5 flex items-center justify-center animate-float-slow">
                            <div class="w-48 h-48 sm:w-60 sm:h-60 rounded-full bg-coke-primary/10 flex items-center justify-center">
                                <svg class="w-32 h-32 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </div>
                        </div>
                    </div>

                    {{-- Drink Info --}}
                    <div>
                        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black text-white tracking-tight">
                            {{ $drink->name }}
                        </h1>
                        <p class="mt-6 text-lg text-coke-muted leading-relaxed">
                            {{ $drink->description }}
                        </p>

                        {{-- Nutrition Facts --}}
                        <div class="mt-10 grid grid-cols-3 gap-4">
                            <div class="bg-coke-surface border border-coke-border rounded-xl p-6 text-center">
                                <div class="text-3xl font-black text-coke-primary">{{ $drink->calories }}</div>
                                <div class="text-sm text-coke-muted mt-1">Calories</div>
                            </div>
                            <div class="bg-coke-surface border border-coke-border rounded-xl p-6 text-center">
                                <div class="text-3xl font-black text-coke-primary">{{ $drink->sugar }}g</div>
                                <div class="text-sm text-coke-muted mt-1">Sugar</div>
                            </div>
                            <div class="bg-coke-surface border border-coke-border rounded-xl p-6 text-center">
                                <div class="text-3xl font-black text-coke-primary">{{ $drink->caffeine }}mg</div>
                                <div class="text-sm text-coke-muted mt-1">Caffeine</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Ingredients Section --}}
        <section class="py-20 bg-coke-surface border-y border-coke-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h2 class="text-3xl font-bold text-white text-center mb-12">What's Inside</h2>
                
                @if ($drink->ingredients->isEmpty())
                    <div class="text-center text-coke-muted py-10">
                        No ingredient information available.
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach ($drink->ingredients as $ingredient)
                            <div class="bg-coke-background border border-coke-border rounded-xl p-6 hover:border-coke-primary/30 transition-all">
                                <div class="flex items-start gap-4">
                                    <div class="w-12 h-12 rounded-lg bg-coke-primary/10 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-6 h-6 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-white font-semibold">{{ $ingredient->name }}</h3>
                                        <p class="text-coke-muted text-sm mt-1">{{ $ingredient->description }}</p>
                                        @if ($ingredient->benefits)
                                            <p class="text-coke-primary/80 text-xs mt-3 flex items-center gap-1">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                {{ $ingredient->benefits }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- CTA --}}
        <section class="py-20 bg-coke-background">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-3xl font-bold text-white">Want to Learn More?</h2>
                <p class="mt-4 text-coke-muted">Explore all our ingredients and discover what makes each drink unique.</p>
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <a href="{{ route('ingredients') }}" class="inline-flex items-center gap-2 bg-coke-primary text-white px-8 py-4 rounded-full font-semibold hover:bg-coke-primary-dark transition-all shadow-coke">
                        View All Ingredients
                    </a>
                    <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 px-8 py-4 rounded-full font-semibold text-white border-2 border-coke-border hover:border-coke-primary transition-all">
                        Contact Us
                    </a>
                </div>
            </div>
        </section>
    </main>

    <livewire:website.components.footer />
</div>
