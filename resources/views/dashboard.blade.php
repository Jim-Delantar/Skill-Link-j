@php
    $me = Auth::user();

    $mySessions = function () use ($me) {
        return \App\Models\SkillSession::whereHas('learningRequest', function ($query) use ($me) {
            $query->where(function ($group) use ($me) {
                $group->where('learner_id', $me->id)
                    ->orWhere('teacher_id', $me->id);
            });
        });
    };

    $pendingCount = $me->receivedRequests()->where('status', 'pending')->count();
    $upcomingCount = $mySessions()->where('status', 'scheduled')->count();
    $completedCount = $mySessions()->where('status', 'completed')->count();
    $teachCount = $me->userSkills()->where('type', 'teach')->count();
    $learnCount = $me->userSkills()->where('type', 'learn')->count();

    $nextSessions = $mySessions()
        ->where('status', 'scheduled')
        ->with(['learningRequest.learner', 'learningRequest.teacher', 'learningRequest.skill'])
        ->orderBy('scheduled_at')
        ->take(3)
        ->get();

    $stats = [
        ['label' => 'Pending requests', 'value' => $pendingCount, 'icon' => 'inbox', 'tone' => 'bg-amber-100 text-amber-700', 'edge' => 'border-t-amber-400', 'href' => route('requests.index'), 'link' => 'Review requests'],
        ['label' => 'Upcoming sessions', 'value' => $upcomingCount, 'icon' => 'calendar', 'tone' => 'bg-sky-100 text-sky-700', 'edge' => 'border-t-sky-400', 'href' => route('sessions.index'), 'link' => 'View sessions'],
        ['label' => 'Completed sessions', 'value' => $completedCount, 'icon' => 'check', 'tone' => 'bg-emerald-100 text-emerald-700', 'edge' => 'border-t-emerald-400', 'href' => route('sessions.index'), 'link' => 'See history'],
        ['label' => 'Skills: teach / learn', 'value' => $teachCount . ' / ' . $learnCount, 'icon' => 'sparkles', 'tone' => 'bg-gold-100 text-gold-700', 'edge' => 'border-t-gold-400', 'href' => route('my-skills.index'), 'link' => 'Manage skills'],
    ];

    $actions = [
        ['href' => route('my-skills.index'), 'icon' => 'sparkles', 'title' => 'Add your skills', 'text' => 'List what you can teach and want to learn.'],
        ['href' => route('find-partners.index'), 'icon' => 'search', 'title' => 'Find partners', 'text' => 'See suggested matches or search by skill.'],
        ['href' => route('requests.index'), 'icon' => 'inbox', 'title' => 'Check your requests', 'text' => 'Accept, decline, or schedule a session.'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
        <p class="mt-1 text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
    </x-slot>

    <div class="space-y-6">

        {{-- Welcome banner --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-maroon-600 via-maroon-700 to-maroon-900 p-7 text-white shadow-md sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-gold-400/20"></div>
            <div class="pointer-events-none absolute -bottom-20 right-24 h-48 w-48 rounded-full bg-white/10"></div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 lg:absolute lg:right-10 lg:top-1/2 lg:mt-0 lg:w-80 lg:-translate-y-1/2">
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur">
                    <p class="text-3xl font-bold">{{ $pendingCount }}</p>
                    <p class="mt-1 text-xs text-maroon-100">Pending requests</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur">
                    <p class="text-3xl font-bold">{{ $upcomingCount }}</p>
                    <p class="mt-1 text-xs text-maroon-100">Upcoming sessions</p>
                </div>
            </div>

            <div class="relative max-w-xl">
                <p class="text-sm font-medium text-maroon-100">Welcome back</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight">{{ $me->name }}</h2>
                <p class="mt-3 text-maroon-100">
                    Share what you know and learn what you want. Find a partner and book your next session.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('find-partners.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-maroon-700 shadow-sm transition hover:bg-maroon-50">
                        <x-icon name="search" class="h-4 w-4" />
                        Find partners
                    </a>
                    <a href="{{ route('my-skills.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/25">
                        <x-icon name="sparkles" class="h-4 w-4" />
                        Manage my skills
                    </a>
                </div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="rounded-2xl border border-maroon-100 border-t-4 {{ $stat['edge'] }} bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-2 text-3xl font-bold text-maroon-900">{{ $stat['value'] }}</p>
                    <a href="{{ $stat['href'] }}" class="mt-1 inline-block text-sm font-medium text-maroon-600 hover:underline">
                        {{ $stat['link'] }}
                    </a>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Next sessions --}}
            <x-panel title="Next sessions" subtitle="Your closest upcoming sessions." class="lg:col-span-3">
                <x-slot name="action">
                    <a href="{{ route('sessions.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">View all</a>
                </x-slot>

                @if ($nextSessions->isEmpty())
                    <x-empty-state icon="calendar">
                        No upcoming sessions yet. Accept or send a request, then schedule a session.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($nextSessions as $session)
                            @php
                                $lr = $session->learningRequest;
                                $other = $lr->teacher_id === $me->id ? $lr->learner : $lr->teacher;
                            @endphp
                            <li class="flex items-center gap-4 py-4">
                                <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-maroon-50 text-maroon-700">
                                    <span class="text-xs font-semibold uppercase">{{ $session->scheduled_at->format('M') }}</span>
                                    <span class="text-xl font-bold leading-none">{{ $session->scheduled_at->format('j') }}</span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-medium text-slate-900">{{ $session->topic }}</p>
                                    <p class="truncate text-sm text-slate-500">
                                        {{ $lr->teacher_id === $me->id ? 'Teaching' : 'Learning from' }} {{ $other->name }}
                                        &middot; {{ $session->scheduled_at->format('g:i A') }}
                                    </p>
                                </div>

                                <x-icon :name="$session->mode === 'online' ? 'video' : 'map-pin'" class="h-5 w-5 shrink-0 text-slate-400" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            {{-- Quick actions --}}
            <x-panel title="Quick actions" subtitle="Jump to what you need." class="lg:col-span-2">
                <ul class="space-y-3">
                    @foreach ($actions as $action)
                        <li>
                            <a href="{{ $action['href'] }}"
                                class="group flex items-center gap-4 rounded-xl border border-maroon-100 bg-maroon-50/40 p-4 transition hover:border-maroon-300 hover:bg-maroon-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-maroon-600 shadow-sm">
                                    <x-icon :name="$action['icon']" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-medium text-slate-900">{{ $action['title'] }}</span>
                                    <span class="block text-sm text-slate-500">{{ $action['text'] }}</span>
                                </span>
                                <x-icon name="arrow-right" class="h-4 w-4 text-slate-300 transition group-hover:text-maroon-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        </div>
    </div>
</x-app-layout>