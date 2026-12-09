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
    <body class="font-sans text-slate-900 antialiased">
        <div class="grid min-h-screen lg:grid-cols-2">
            <div class="relative hidden overflow-hidden bg-gradient-to-br from-maroon-700 via-maroon-800 to-maroon-900 lg:flex lg:flex-col lg:justify-between lg:p-12">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-16 h-80 w-80 rounded-full bg-white/10"></div>

                <a href="/" class="relative">
                    <x-brand size="lg" :dark="true" />
                </a>

                <div class="relative">
                    <h2 class="max-w-lg text-4xl font-bold leading-tight text-white">
                        Every student has something to teach and something to learn.
                    </h2>
                    <p class="mt-4 max-w-md text-lg text-maroon-100">
                        Join a study group in your field, learn with classmates at your level, and share what you know.
                    </p>

                    <ul class="mt-8 space-y-3 text-maroon-100">
                        <li class="flex items-center gap-3">
                            <x-icon name="check" class="h-5 w-5 text-gold-300" /> List what you can teach and want to learn
                        </li>
                        <li class="flex items-center gap-3">
                            <x-icon name="check" class="h-5 w-5 text-gold-300" /> Join study groups sorted by expertise level
                        </li>
                        <li class="flex items-center gap-3">
                            <x-icon name="check" class="h-5 w-5 text-gold-300" /> Attend mentor-led group sessions and rate them
                        </li>
                    </ul>
                </div>

                <p class="relative text-sm text-maroon-200">Share skills. Learn together.</p>
            </div>

            <div class="flex items-center justify-center bg-gradient-to-br from-maroon-100 via-maroon-50 to-gold-100 px-6 py-12">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex justify-center lg:hidden">
                        <a href="/">
                            <x-brand size="lg" />
                        </a>
                    </div>

                    <div class="rounded-2xl border-t-4 border-gold-400 bg-white p-8 shadow-xl ring-1 ring-maroon-100">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>