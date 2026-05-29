<div class="min-h-screen flex flex-col">
    <livewire:website.components.navbar />

    <main class="flex-1">
        {{-- Hero Section --}}
        <section class="relative min-h-[90vh] flex items-center justify-center overflow-hidden bg-coke-background">
            {{-- Animated background elements --}}
            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                <div class="bubble w-4 h-4 left-[10%]" style="animation-duration: 8s; animation-delay: 0s;"></div>
                <div class="bubble w-6 h-6 left-[20%]" style="animation-duration: 10s; animation-delay: 1s;"></div>
                <div class="bubble w-3 h-3 left-[35%]" style="animation-duration: 7s; animation-delay: 2s;"></div>
                <div class="bubble w-5 h-5 left-[50%]" style="animation-duration: 9s; animation-delay: 0.5s;"></div>
                <div class="bubble w-4 h-4 left-[65%]" style="animation-duration: 11s; animation-delay: 1.5s;"></div>
                <div class="bubble w-6 h-6 left-[80%]" style="animation-duration: 8s; animation-delay: 3s;"></div>
                <div class="bubble w-3 h-3 left-[90%]" style="animation-duration: 10s; animation-delay: 2.5s;"></div>
                
                {{-- Glow orbs --}}
                <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-coke-primary/10 rounded-full blur-3xl animate-pulse-glow"></div>
                <div class="absolute bottom-1/4 right-1/4 w-80 h-80 bg-coke-primary/5 rounded-full blur-3xl animate-pulse-glow" style="animation-delay: 1.5s;"></div>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <div class="animate-fade-in-up">
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-coke-primary/10 border border-coke-primary/20 text-coke-primary text-sm font-medium mb-8">
                        <span class="w-2 h-2 rounded-full bg-coke-primary animate-pulse"></span>
                        Refreshing the World Since 1886
                    </div>
                    
                    <h1 class="text-5xl sm:text-6xl lg:text-8xl font-black text-white tracking-tight leading-none">
                        Taste the
                        <span class="text-coke-primary relative">
                            Feeling
                            <svg class="absolute -bottom-2 left-0 w-full" viewBox="0 0 200 12" fill="none">
                                <path d="M2 10C50 2 150 2 198 10" stroke="#F40009" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </h1>
                    
                    <p class="mt-8 text-xl text-coke-muted max-w-2xl mx-auto leading-relaxed">
                        Discover the iconic taste of Coca-Cola. Explore our range of refreshing drinks, 
                        learn about our ingredients, and find your perfect match.
                    </p>
                    
                    <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                        <a href="{{ route('drinks') }}" 
                           class="inline-flex items-center gap-2 bg-coke-primary text-white px-8 py-4 rounded-full text-lg font-semibold hover:bg-coke-primary-dark transition-all shadow-coke hover:shadow-coke-lg">
                            Explore Drinks
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                            </svg>
                        </a>
                        <a href="{{ route('ingredients') }}" 
                           class="inline-flex items-center gap-2 px-8 py-4 rounded-full text-lg font-semibold text-white border-2 border-coke-border hover:border-coke-primary hover:text-coke-primary transition-all">
                            Our Ingredients
                        </a>
                    </div>
                </div>

                {{-- Floating drink cards --}}
                <div class="mt-20 grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto">
                    @foreach ($drinks as $index => $drink)
                        <a href="{{ route('drink.detail', $drink->slug) }}" 
                           class="group bg-coke-surface/50 backdrop-blur-sm border border-coke-border rounded-2xl p-6 hover:border-coke-primary/50 transition-all hover:-translate-y-2 animate-float"
                           style="animation-delay: {{ $index * 0.5 }}s;">
                            <div class="w-12 h-12 rounded-xl bg-coke-primary/10 flex items-center justify-center mb-4 group-hover:bg-coke-primary/20 transition-colors">
                                <svg class="w-6 h-6 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </div>
                            <h3 class="text-white font-semibold text-sm">{{ $drink->name }}</h3>
                            <p class="text-coke-muted text-xs mt-1">{{ $drink->calories }} cal</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Stats Section --}}
        <section class="py-24 bg-coke-surface border-y border-coke-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-8">
                    @foreach ($stats as $stat)
                        <div class="text-center reveal">
                            <div class="text-4xl sm:text-5xl font-black text-coke-primary">{{ $stat['value'] }}</div>
                            <div class="mt-2 text-coke-muted">{{ $stat['label'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Featured Drinks Section --}}
        <section class="py-24 bg-coke-background">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16 reveal">
                    <h2 class="text-3xl sm:text-4xl font-bold text-white">Our Signature Drinks</h2>
                    <p class="mt-4 text-coke-muted max-w-2xl mx-auto">From the classic taste you know and love to exciting new flavors, find your perfect refreshment.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach ($drinks as $drink)
                        <a href="{{ route('drink.detail', $drink->slug) }}" class="group reveal">
                            <div class="bg-coke-surface border border-coke-border rounded-2xl overflow-hidden hover:border-coke-primary/50 transition-all hover:-translate-y-1">
                                <div class="h-48 bg-gradient-to-br from-coke-primary/20 to-coke-primary/5 flex items-center justify-center">
                                    <div class="w-20 h-20 rounded-full bg-coke-primary/10 flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <svg class="w-10 h-10 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="p-6">
                                    <h3 class="text-white font-semibold text-lg">{{ $drink->name }}</h3>
                                    <p class="text-coke-muted text-sm mt-2 line-clamp-2">{{ $drink->description }}</p>
                                    <div class="mt-4 flex items-center gap-4 text-xs text-coke-muted">
                                        <span class="flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                                            </svg>
                                            {{ $drink->calories }} cal
                                        </span>
                                        <span class="flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                            </svg>
                                            {{ $drink->caffeine }}mg caffeine
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="text-center mt-12">
                    <a href="{{ route('drinks') }}" class="inline-flex items-center gap-2 text-coke-primary font-semibold hover:text-white transition-colors">
                        View All Drinks
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>

        {{-- Ingredients Section --}}
        <section class="py-24 bg-coke-surface border-y border-coke-border">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-16 reveal">
                    <h2 class="text-3xl sm:text-4xl font-bold text-white">Quality Ingredients</h2>
                    <p class="mt-4 text-coke-muted max-w-2xl mx-auto">We use only the finest ingredients to create the refreshing taste you love.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($ingredients as $ingredient)
                        <div class="bg-coke-background border border-coke-border rounded-xl p-6 hover:border-coke-primary/30 transition-all reveal">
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
                                        <p class="text-coke-primary/80 text-xs mt-2">{{ $ingredient->benefits }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="text-center mt-12">
                    <a href="{{ route('ingredients') }}" class="inline-flex items-center gap-2 text-coke-primary font-semibold hover:text-white transition-colors">
                        Explore All Ingredients
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>

        {{-- Contact CTA Section --}}
        <section class="py-24 bg-coke-background relative overflow-hidden">
            <div class="absolute inset-0">
                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[600px] h-[600px] bg-coke-primary/5 rounded-full blur-3xl"></div>
            </div>
            
            <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center reveal">
                <h2 class="text-3xl sm:text-4xl font-bold text-white">Get In Touch</h2>
                <p class="mt-4 text-coke-muted max-w-2xl mx-auto">Have questions about our products or ingredients? We'd love to hear from you.</p>
                <a href="{{ route('contact') }}" 
                   class="mt-8 inline-flex items-center gap-2 bg-coke-primary text-white px-8 py-4 rounded-full text-lg font-semibold hover:bg-coke-primary-dark transition-all shadow-coke hover:shadow-coke-lg">
                    Contact Us
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </a>
            </div>
        </section>
    </main>

    <livewire:website.components.footer />
</div>
