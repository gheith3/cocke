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
                    Contact <span class="text-coke-primary">Us</span>
                </h1>
                <p class="mt-6 text-xl text-coke-muted max-w-2xl mx-auto">
                    Have a question or feedback? We'd love to hear from you. Reach out and we'll get back to you as soon as possible.
                </p>
            </div>
        </section>

        {{-- Contact Form --}}
        <section class="py-16 bg-coke-surface border-y border-coke-border">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                @if ($success)
                    <div class="bg-green-500/10 border border-green-500/20 rounded-xl p-8 text-center mb-8">
                        <div class="w-16 h-16 rounded-full bg-green-500/20 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2">Message Sent!</h3>
                        <p class="text-coke-muted">Thank you for reaching out. We'll get back to you soon.</p>
                        <button wire:click="$set('success', false)" class="mt-4 text-coke-primary hover:text-white transition-colors text-sm font-medium">
                            Send another message
                        </button>
                    </div>
                @else
                    <form wire:submit="submit" class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            {{-- Name --}}
                            <div>
                                <label for="name" class="block text-sm font-medium text-coke-muted mb-2">Name</label>
                                <input 
                                    type="text" 
                                    id="name" 
                                    wire:model="name"
                                    class="w-full bg-coke-background border border-coke-border rounded-lg px-4 py-3 text-white placeholder-coke-muted focus:outline-none focus:border-coke-primary focus:ring-1 focus:ring-coke-primary transition-colors"
                                    placeholder="Your name"
                                >
                                @error('name')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Email --}}
                            <div>
                                <label for="email" class="block text-sm font-medium text-coke-muted mb-2">Email</label>
                                <input 
                                    type="email" 
                                    id="email" 
                                    wire:model="email"
                                    class="w-full bg-coke-background border border-coke-border rounded-lg px-4 py-3 text-white placeholder-coke-muted focus:outline-none focus:border-coke-primary focus:ring-1 focus:ring-coke-primary transition-colors"
                                    placeholder="your@email.com"
                                >
                                @error('email')
                                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Subject --}}
                        <div>
                            <label for="subject" class="block text-sm font-medium text-coke-muted mb-2">Subject</label>
                            <input 
                                type="text" 
                                id="subject" 
                                wire:model="subject"
                                class="w-full bg-coke-background border border-coke-border rounded-lg px-4 py-3 text-white placeholder-coke-muted focus:outline-none focus:border-coke-primary focus:ring-1 focus:ring-coke-primary transition-colors"
                                placeholder="What's this about?"
                            >
                            @error('subject')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Message --}}
                        <div>
                            <label for="message" class="block text-sm font-medium text-coke-muted mb-2">Message</label>
                            <textarea 
                                id="message" 
                                wire:model="message"
                                rows="6"
                                class="w-full bg-coke-background border border-coke-border rounded-lg px-4 py-3 text-white placeholder-coke-muted focus:outline-none focus:border-coke-primary focus:ring-1 focus:ring-coke-primary transition-colors resize-none"
                                placeholder="Tell us what's on your mind..."
                            ></textarea>
                            @error('message')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Submit --}}
                        <button 
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-coke-primary text-white px-8 py-4 rounded-full font-semibold hover:bg-coke-primary-dark transition-all shadow-coke hover:shadow-coke-lg disabled:opacity-50"
                        >
                            <span wire:loading.remove>Send Message</span>
                            <span wire:loading>Sending...</span>
                            <svg wire:loading.remove class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                            <svg wire:loading class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </button>
                    </form>
                @endif
            </div>
        </section>

        {{-- Contact Info --}}
        <section class="py-16 bg-coke-background">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="text-center">
                        <div class="w-14 h-14 rounded-full bg-coke-primary/10 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-6 h-6 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <h3 class="text-white font-semibold">Email</h3>
                        <p class="text-coke-muted text-sm mt-1">contact@coca-cola.com</p>
                    </div>
                    <div class="text-center">
                        <div class="w-14 h-14 rounded-full bg-coke-primary/10 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-6 h-6 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <h3 class="text-white font-semibold">Phone</h3>
                        <p class="text-coke-muted text-sm mt-1">1-800-438-2653</p>
                    </div>
                    <div class="text-center">
                        <div class="w-14 h-14 rounded-full bg-coke-primary/10 flex items-center justify-center mx-auto mb-4">
                            <svg class="w-6 h-6 text-coke-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-white font-semibold">Location</h3>
                        <p class="text-coke-muted text-sm mt-1">Atlanta, Georgia, USA</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <livewire:website.components.footer />
</div>
