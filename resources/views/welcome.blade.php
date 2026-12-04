<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>SkillLink - Share skills. Learn together.</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white font-sans text-slate-800 antialiased">

        <header class="border-b border-slate-100 bg-white">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="/">
                    <x-brand />
                </a>

                <nav class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="rounded-xl bg-maroon-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="rounded-xl bg-maroon-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        {{-- Hero --}}
        <section class="bg-gradient-to-b from-maroon-50 via-white to-white">
            <div class="mx-auto max-w-6xl px-4 py-20 text-center sm:px-6 lg:px-8 lg:py-28">
                <span class="inline-flex rounded-full bg-maroon-100 px-3 py-1 text-xs font-semibold text-maroon-700">
                    Student skill-sharing platform
                </span>

                <h1 class="mx-auto mt-6 max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-6xl">
                    Every student has something to <span class="text-maroon-600">teach</span> and something to <span class="text-gold-600">learn</span>.
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-lg text-slate-600">
                    SkillLink connects students who can teach a skill with students who want to learn it, so everyone can grow together without relying only on formal tutoring.
                </p>

                <div class="mt-10 flex flex-wrap items-center justify-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            Go to dashboard
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                                Get started
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        @endif

                        <a href="{{ route('login') }}"
                            class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            I already have an account
                        </a>
                    @endauth
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="text-center">
                <h2 class="text-3xl font-bold tracking-tight text-slate-900">How it works</h2>
                <p class="mt-2 text-slate-600">From sign-up to your first session in four simple steps.</p>
            </div>

            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['1', 'Create your profile', 'Register and tell others about your course and year level.'],
                    ['2', 'List your skills', 'Add what you can teach and what you want to learn.'],
                    ['3', 'Get matched', 'Find partners whose skills fit yours, then send a request.'],
                    ['4', 'Learn and rate', 'Hold your session, then leave feedback for each other.'],
                ] as $step)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-maroon-600 text-sm font-bold text-white">
                            {{ $step[0] }}
                        </span>
                        <h3 class="mt-4 font-semibold text-slate-900">{{ $step[1] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $step[2] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Features --}}
        <section class="bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 lg:px-8">
                <div class="text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-slate-900">Everything you need to share skills</h2>
                </div>

                <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['sparkles', 'Showcase your skills', 'Build a profile with the skills you teach and your level in each one.'],
                        ['search', 'Smart matching', 'Two-way matches rank first, so you meet people who can teach you and want to learn from you.'],
                        ['inbox', 'Simple requests', 'Send a learning request. The other student can accept or decline.'],
                        ['calendar', 'Easy scheduling', 'Pick a date and time, online or in person, and share a meeting link.'],
                        ['check', 'Feedback and ratings', 'After each completed session, both students can leave a rating and a comment.'],
                        ['clock', 'Track your activity', 'See pending requests and upcoming and completed sessions in one place.'],
                    ] as $feature)
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-maroon-50 text-maroon-600">
                                <x-icon :name="$feature[0]" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-4 font-semibold text-slate-900">{{ $feature[1] }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $feature[2] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Categories --}}
        <section class="mx-auto max-w-6xl px-4 py-16 text-center sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-slate-900">Skills students are sharing</h2>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @foreach (['Programming', 'Graphic Design', 'Video Editing', 'Photography', 'Public Speaking', 'Academic Skills', 'Languages', 'Music & Arts'] as $category)
                    <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm">
                        {{ $category }}
                    </span>
                @endforeach
            </div>
        </section>

        {{-- Call to action --}}
        <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-maroon-600 via-maroon-700 to-maroon-900 px-8 py-14 text-center shadow-sm">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-white/10"></div>

                <h2 class="relative text-3xl font-bold text-white">Ready to share what you know?</h2>
                <p class="relative mx-auto mt-3 max-w-xl text-maroon-100">
                    Join SkillLink, add your skills, and find your first learning partner today.
                </p>

                <div class="relative mt-8">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex rounded-xl bg-white px-6 py-3 text-sm font-semibold text-maroon-700 shadow-sm transition hover:bg-maroon-50">
                            Go to dashboard
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="inline-flex rounded-xl bg-white px-6 py-3 text-sm font-semibold text-maroon-700 shadow-sm transition hover:bg-maroon-50">
                                Create your account
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </section>

        <footer class="border-t border-slate-100 py-8 text-center text-sm text-slate-500">
            SkillLink &middot; A skill-sharing platform for students.
        </footer>
    </body>
</html>