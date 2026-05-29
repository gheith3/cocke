<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="description" content="Discover the world of Coca-Cola. Explore our drinks, ingredients, and nutritional information.">
        <meta name="theme-color" content="#F40009">

        {{-- Open Graph --}}
        <meta property="og:title" content="{{ $title ?? config('app.name') }}">
        <meta property="og:description" content="Discover the world of Coca-Cola. Explore our drinks, ingredients, and nutritional information.">
        <meta property="og:type" content="website">

        <title>{{ $title ?? config('app.name') }}</title>

        {{-- Google Fonts - Inter --}}
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles

        <style>
            /* Custom scrollbar */
            ::-webkit-scrollbar {
                width: 8px;
            }
            ::-webkit-scrollbar-track {
                background: #0A0A0A;
            }
            ::-webkit-scrollbar-thumb {
                background: #2A2A2A;
                border-radius: 4px;
            }
            ::-webkit-scrollbar-thumb:hover {
                background: #F40009;
            }
        </style>
    </head>
    <body class="bg-coke-background text-coke-text font-sans antialiased">
        {{ $slot }}

        @livewireScripts

        <script>
            // Intersection Observer for scroll-triggered animations
            document.addEventListener('DOMContentLoaded', function() {
                const observerOptions = {
                    root: null,
                    rootMargin: '0px',
                    threshold: 0.1
                };

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('revealed');
                            observer.unobserve(entry.target);
                        }
                    });
                }, observerOptions);

                document.querySelectorAll('.reveal').forEach(el => {
                    observer.observe(el);
                });
            });
        </script>
    </body>
</html>
