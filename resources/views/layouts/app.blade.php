<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SkillLink</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <style>[x-cloak] { display: none !important; }</style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gradient-to-br from-maroon-100 via-maroon-50 to-gold-100 bg-fixed font-sans text-slate-800 antialiased">
        @include('layouts.navigation')

        @isset($header)
            <header class="border-b border-maroon-200/60 bg-white/40 backdrop-blur">
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                    <div class="border-l-4 border-gold-400 pl-4">
                        {{ $header }}
                    </div>
                </div>
            </header>
        @endisset

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-7xl px-4 pb-8 text-center text-xs text-maroon-700/70 sm:px-6 lg:px-8">
            SkillLink &middot; Every student has something to teach and something to learn.
        </footer>
    </body>
</html>