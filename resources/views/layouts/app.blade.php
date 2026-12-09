<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SkillLink</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <style>[x-cloak] { display: none !important; }</style>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-gradient-to-br from-maroon-200 via-maroon-100 to-gold-200 bg-fixed font-sans text-slate-800 antialiased">
        @include('layouts.navigation')

        @isset($header)
            {{--
                Dark maroon title band. The [&_...] classes recolor the text that each page
                puts in its header (dark titles become white, grey text becomes light pink,
                maroon links become gold) so every page matches without editing each one.
            --}}
            <header class="relative overflow-hidden bg-gradient-to-r from-maroon-800 via-maroon-700 to-maroon-800 shadow-inner
                [&_.text-slate-900]:text-white [&_.text-slate-500]:text-maroon-100
                [&_a.text-maroon-600]:text-gold-300 [&_a.text-maroon-600:hover]:text-gold-200">
                <div class="pointer-events-none absolute -right-20 -top-24 h-64 w-64 rounded-full bg-gold-400/10"></div>
                <div class="relative mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <div class="border-l-4 border-gold-400 pl-4">
                        {{ $header }}
                    </div>
                </div>
            </header>
        @endisset

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>

        <footer class="mt-6 border-t-4 border-gold-400 bg-maroon-900 py-6">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 text-sm text-maroon-200 sm:flex-row sm:px-6 lg:px-8">
                <x-brand :dark="true" />
                <p>Every student has something to teach and something to learn.</p>
            </div>
        </footer>
    </body>
</html>
