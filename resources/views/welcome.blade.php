<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>SkillLink - Share skills. Learn together.</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gradient-to-br from-maroon-100 via-maroon-50 to-gold-100 bg-fixed font-sans text-slate-800 antialiased">

        @php
            // Study groups (categories) from the database; sample names are used until some exist.
            // rescue() returns an empty list instead of crashing if the database is not set up yet.
            $groupNames = rescue(fn () => \App\Models\Category::orderBy('name')->pluck('name'), collect(), false);

            if ($groupNames->isEmpty()) {
                $groupNames = collect(['Programming', 'Graphic Design', 'Video Editing', 'Photography', 'Public Speaking', 'Academic Skills', 'Languages', 'Music & Arts']);
            }
        @endphp

        {{-- Top bar --}}
        <header class="border-b-4 border-gold-400 bg-maroon-700 shadow-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="/">
                    <x-brand :dark="true" />
                </a>

                <nav class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="rounded-xl bg-gold-400 px-4 py-2 text-sm font-semibold text-maroon-900 shadow-sm transition hover:bg-gold-300">
                            Home
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="rounded-xl px-4 py-2 text-sm font-semibold text-maroon-100 transition hover:bg-white/10 hover:text-white">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="rounded-xl bg-gold-400 px-4 py-2 text-sm font-semibold text-maroon-900 shadow-sm transition hover:bg-gold-300">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        {{-- Hero --}}
        <section class="relative overflow-hidden bg-gradient-to-br from-maroon-600 via-maroon-700 to-maroon-900">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-gold-400/15"></div>
            <div class="pointer-events-none absolute -bottom-32 left-1/3 h-80 w-80 rounded-full bg-white/5"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-20">

                {{-- Left: message --}}
                <div>
                    <span class="inline-flex rounded-full bg-gold-400 px-3 py-1 text-xs font-bold uppercase tracking-wider text-maroon-900">
                        Student study groups
                    </span>

                    <h1 class="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl">
                        Every student has something to
                        <span class="text-gold-300">teach</span>
                        and something to
                        <span class="underline decoration-gold-400 decoration-4 underline-offset-8">learn</span>.
                    </h1>

                    <p class="mt-6 max-w-xl text-lg text-maroon-100">
                        SkillLink groups students by field and expertise level. Join a study group, learn from a mentor alongside classmates at your level, and grow together without relying only on formal tutoring.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-gold-400 px-6 py-3 text-sm font-bold text-maroon-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-gold-300">
                                Go to Home
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </a>
                        @else
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                    class="inline-flex items-center gap-2 rounded-xl bg-gold-400 px-6 py-3 text-sm font-bold text-maroon-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-gold-300">
                                    Get started
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </a>
                            @endif

                            <a href="{{ route('login') }}"
                                class="rounded-xl border border-white/30 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                                I already have an account
                            </a>
                        @endauth
                    </div>

                    <ul class="mt-8 grid gap-3 text-sm text-maroon-100 sm:grid-cols-3">
                        @foreach (['Grouped by level', 'Mentor-led sessions', 'Rate every mentor'] as $point)
                            <li class="flex items-center gap-2">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold-400 text-maroon-900">
                                    <x-icon name="check" class="h-3.5 w-3.5" />
                                </span>
                                {{ $point }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Right: sample preview cards --}}
                <div class="relative mx-auto w-full max-w-md space-y-4 lg:max-w-none">
                    <div class="rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-black/5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-wider text-gold-600">Sample study group</p>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Member</span>
                        </div>

                        <div class="mt-4 flex items-center gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-maroon-600 text-gold-300">
                                <x-icon name="users" class="h-6 w-6" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">Programming Group</p>
                                <p class="text-sm text-slate-500">24 members &middot; 6 mentors</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-1.5">
                            <span class="rounded-full bg-maroon-100 px-2.5 py-1 text-xs font-medium text-maroon-800">Advanced: 6</span>
                            <span class="rounded-full bg-gold-100 px-2.5 py-1 text-xs font-medium text-gold-800">Intermediate: 8</span>
                            <span class="rounded-full bg-sky-100 px-2.5 py-1 text-xs font-medium text-sky-800">Beginner: 10</span>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-black/5 lg:ml-12">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold uppercase tracking-wider text-gold-600">Sample group session</p>
                            <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-medium text-sky-700 ring-1 ring-inset ring-sky-600/20">Beginner</span>
                        </div>

                        <p class="mt-3 font-semibold text-slate-900">Intro to Python</p>
                        <p class="text-sm text-slate-500">Mentor: Maria S. (Advanced)</p>
                        <div class="mt-2 space-y-1.5 text-sm text-slate-600">
                            <p class="flex items-center gap-2"><x-icon name="clock" class="h-4 w-4 text-slate-400" /> Sat, 2:00 PM</p>
                            <p class="flex items-center gap-2"><x-icon name="users" class="h-4 w-4 text-slate-400" /> 6 / 10 joined</p>
                        </div>

                        <div class="mt-4">
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-maroon-600 px-3.5 py-2 text-sm font-semibold text-white">
                                <x-icon name="plus" class="h-4 w-4" /> Join session
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="text-center">
                <span class="inline-flex rounded-full bg-maroon-600 px-3 py-1 text-xs font-bold uppercase tracking-wider text-white">How it works</span>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-maroon-900">From sign-up to your first group session</h2>
                <p class="mt-2 text-slate-600">Four simple steps.</p>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['1', 'plus', 'Create your profile', 'Register and tell others about your course and year level.', 'border-t-maroon-600'],
                    ['2', 'sparkles', 'List your skills and level', 'Add what you can teach and want to learn: beginner, intermediate, or advanced.', 'border-t-gold-400'],
                    ['3', 'users', 'Join your study group', 'You are placed in groups like Programming, sorted with students at your level.', 'border-t-maroon-600'],
                    ['4', 'check', 'Learn together and rate', 'Join a group session led by a mentor, then rate how it went.', 'border-t-gold-400'],
                ] as $step)
                    <div class="relative rounded-2xl border border-maroon-100 border-t-4 {{ $step[4] }} bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        <span class="absolute right-5 top-4 text-5xl font-extrabold text-maroon-100">{{ $step[0] }}</span>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-maroon-600 text-gold-300 shadow-sm">
                            <x-icon :name="$step[1]" class="h-6 w-6" />
                        </span>
                        <h3 class="mt-4 font-semibold text-maroon-900">{{ $step[2] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $step[3] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Features --}}
        <section class="bg-maroon-900">
            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
                <div class="text-center">
                    <h2 class="text-3xl font-bold tracking-tight text-white">Everything you need to learn as a group</h2>
                    <p class="mt-2 text-maroon-200">Groups, levels, mentors, and sessions in one place.</p>
                </div>

                <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['users', 'Study groups', 'Every field has its own group, so you learn with classmates who share the same interest.'],
                        ['sparkles', 'Grouped by expertise', 'Members are separated into beginner, intermediate, and advanced, so sessions match your level.'],
                        ['calendar', 'Group study sessions', 'Mentors host sessions for many students at once, online or in person, with a set number of slots.'],
                        ['check', 'Mentor ratings', 'After each session, participants rate the mentor, so the best mentors stand out.'],
                        ['search', 'One-on-one help too', 'Need extra help? Find a partner and send a personal learning request.'],
                        ['clock', 'Track your activity', 'See your groups, upcoming sessions, and completed sessions in one place.'],
                    ] as $feature)
                        <div class="rounded-2xl bg-white/5 p-6 ring-1 ring-white/10 transition hover:bg-white/10">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gold-400 text-maroon-900">
                                <x-icon :name="$feature[0]" class="h-6 w-6" />
                            </span>
                            <h3 class="mt-4 font-semibold text-white">{{ $feature[1] }}</h3>
                            <p class="mt-1 text-sm text-maroon-100/80">{{ $feature[2] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Study groups --}}
        <section class="mx-auto max-w-7xl px-4 py-14 text-center sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-maroon-900">Study groups you can join</h2>
            <p class="mt-2 text-slate-600">Pick your field, then learn with students at your level.</p>

            <div class="mx-auto mt-8 flex max-w-4xl flex-wrap justify-center gap-3">
                @foreach ($groupNames as $name)
                    <span class="inline-flex items-center gap-2 rounded-full border border-maroon-200 bg-white px-4 py-2 text-sm font-medium text-maroon-800 shadow-sm transition hover:-translate-y-0.5 hover:border-gold-400">
                        <x-icon name="users" class="h-4 w-4 text-gold-600" />
                        {{ $name }} Group
                    </span>
                @endforeach
            </div>
        </section>

        {{-- Call to action --}}
        <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-gold-400 via-gold-300 to-gold-200 px-8 py-12 text-center shadow-md">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-white/30"></div>
                <div class="pointer-events-none absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-maroon-600/10"></div>

                <h2 class="relative text-3xl font-bold text-maroon-900">Ready to share what you know?</h2>
                <p class="relative mx-auto mt-3 max-w-xl text-maroon-800">
                    Join SkillLink, add your skills, and find your study group today.
                </p>

                <div class="relative mt-7">
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex rounded-xl bg-maroon-600 px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:-translate-y-0.5 hover:bg-maroon-500">
                            Go to Home
                        </a>
                    @else
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="inline-flex rounded-xl bg-maroon-600 px-6 py-3 text-sm font-bold text-white shadow-lg transition hover:-translate-y-0.5 hover:bg-maroon-500">
                                Create your account
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </section>

        <footer class="border-t-4 border-gold-400 bg-maroon-900 py-8">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 text-sm text-maroon-200 sm:flex-row sm:px-6 lg:px-8">
                <x-brand :dark="true" />
                <p>A study group platform for students.</p>
            </div>
        </footer>
    </body>
</html>
