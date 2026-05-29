<nav class="sticky top-0 z-50 bg-coke-background/90 backdrop-blur-sm border-b border-coke-border">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

            <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-black text-white tracking-tight">
                <svg class="w-8 h-8 text-coke-primary" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>
                </svg>
                Coca-Cola
            </a>

            {{-- Desktop links --}}
            <div class="hidden sm:flex items-center gap-8">
                <a href="{{ route('home') }}"
                   class="text-sm font-medium transition-colors {{ request()->routeIs('home') ? 'text-coke-primary' : 'text-coke-muted hover:text-white' }}">
                    Home
                </a>
                <a href="{{ route('drinks') }}"
                   class="text-sm font-medium transition-colors {{ request()->routeIs('drinks', 'drink.detail') ? 'text-coke-primary' : 'text-coke-muted hover:text-white' }}">
                    Drinks
                </a>
                <a href="{{ route('ingredients') }}"
                   class="text-sm font-medium transition-colors {{ request()->routeIs('ingredients') ? 'text-coke-primary' : 'text-coke-muted hover:text-white' }}">
                    Ingredients
                </a>
                <a href="{{ route('contact') }}"
                   class="text-sm font-medium transition-colors {{ request()->routeIs('contact') ? 'text-coke-primary' : 'text-coke-muted hover:text-white' }}">
                    Contact
                </a>
            </div>

            {{-- Mobile toggle --}}
            <button wire:click="toggleMobile"
                    class="sm:hidden p-2 rounded-md text-coke-muted hover:text-white hover:bg-coke-surface transition-colors"
                    aria-label="Toggle menu">
                @if ($mobileOpen)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                @endif
            </button>
        </div>

        {{-- Mobile menu --}}
        @if ($mobileOpen)
            <div class="sm:hidden border-t border-coke-border py-3 space-y-1 bg-coke-background">
                <a href="{{ route('home') }}"
                   wire:click="$set('mobileOpen', false)"
                   class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('home') ? 'text-coke-primary bg-coke-primary/10' : 'text-coke-muted hover:text-white hover:bg-coke-surface' }} transition-colors">
                    Home
                </a>
                <a href="{{ route('drinks') }}"
                   wire:click="$set('mobileOpen', false)"
                   class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('drinks', 'drink.detail') ? 'text-coke-primary bg-coke-primary/10' : 'text-coke-muted hover:text-white hover:bg-coke-surface' }} transition-colors">
                    Drinks
                </a>
                <a href="{{ route('ingredients') }}"
                   wire:click="$set('mobileOpen', false)"
                   class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('ingredients') ? 'text-coke-primary bg-coke-primary/10' : 'text-coke-muted hover:text-white hover:bg-coke-surface' }} transition-colors">
                    Ingredients
                </a>
                <a href="{{ route('contact') }}"
                   wire:click="$set('mobileOpen', false)"
                   class="block px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('contact') ? 'text-coke-primary bg-coke-primary/10' : 'text-coke-muted hover:text-white hover:bg-coke-surface' }} transition-colors">
                    Contact
                </a>
            </div>
        @endif
    </div>
</nav>
