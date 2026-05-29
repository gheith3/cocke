<footer class="bg-coke-surface border-t border-coke-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            {{-- Brand --}}
            <div class="md:col-span-2">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-black text-white tracking-tight">
                    <svg class="w-8 h-8 text-coke-primary" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                    </svg>
                    Coca-Cola
                </a>
                <p class="mt-4 text-coke-muted text-sm max-w-sm">
                    Refreshing the world since 1886. Discover our range of beverages, learn about our ingredients, and find your perfect match.
                </p>
            </div>

            {{-- Quick Links --}}
            <div>
                <h3 class="text-white font-semibold mb-4">Quick Links</h3>
                <nav class="space-y-2">
                    <a href="{{ route('home') }}" class="block text-sm text-coke-muted hover:text-coke-primary transition-colors">Home</a>
                    <a href="{{ route('drinks') }}" class="block text-sm text-coke-muted hover:text-coke-primary transition-colors">Drinks</a>
                    <a href="{{ route('ingredients') }}" class="block text-sm text-coke-muted hover:text-coke-primary transition-colors">Ingredients</a>
                    <a href="{{ route('contact') }}" class="block text-sm text-coke-muted hover:text-coke-primary transition-colors">Contact</a>
                </nav>
            </div>

            {{-- Contact Info --}}
            <div>
                <h3 class="text-white font-semibold mb-4">Contact</h3>
                <div class="space-y-2 text-sm text-coke-muted">
                    <p>Atlanta, Georgia, USA</p>
                    <p>1-800-438-2653</p>
                    <p>contact@coca-cola.com</p>
                </div>
            </div>
        </div>

        <div class="mt-12 pt-8 border-t border-coke-border flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-sm text-coke-muted">&copy; {{ date('Y') }} The Coca-Cola Company. All rights reserved.</p>
            <p class="text-sm text-coke-muted">Refresh the World. Make a Difference.</p>
        </div>
    </div>
</footer>
