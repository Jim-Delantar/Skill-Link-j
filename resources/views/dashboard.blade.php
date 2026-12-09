@php
    $me = Auth::user();

    // One-on-one sessions I am part of.
    $mySessions = function () use ($me) {
        return \App\Models\SkillSession::whereHas('learningRequest', function ($query) use ($me) {
            $query->where(function ($group) use ($me) {
                $group->where('learner_id', $me->id)
                    ->orWhere('teacher_id', $me->id);
            });
        });
    };

    // Group sessions I lead as mentor or joined.
    $myGroupSessions = function () use ($me) {
        return \App\Models\GroupSession::where(function ($query) use ($me) {
            $query->where('host_id', $me->id)
                ->orWhereHas('participants', fn ($p) => $p->whereKey($me->id));
        });
    };

    $pendingCount = $me->receivedRequests()->where('status', 'pending')->count();
    $upcomingCount = $mySessions()->where('status', 'scheduled')->count()
        + $myGroupSessions()->where('status', 'scheduled')->count();
    $completedCount = $mySessions()->where('status', 'completed')->count()
        + $myGroupSessions()->where('status', 'completed')->count();
    $teachCount = $me->userSkills()->where('type', 'teach')->count();
    $learnCount = $me->userSkills()->where('type', 'learn')->count();

    // How many study groups (categories) I belong to.
    $groupCount = \App\Models\Category::whereHas('skills.userSkills', fn ($q) => $q->where('user_id', $me->id))->count();

    // Next sessions: group and one-on-one mixed together, closest first.
    $nextOneOnOne = $mySessions()
        ->where('status', 'scheduled')
        ->with(['learningRequest.learner', 'learningRequest.teacher'])
        ->orderBy('scheduled_at')
        ->take(4)
        ->get()
        ->map(function ($session) use ($me) {
            $lr = $session->learningRequest;
            $iTeach = $lr->teacher_id === $me->id;

            return [
                'type' => '1-on-1',
                'topic' => $session->topic,
                'when' => $session->scheduled_at,
                'mode' => $session->mode,
                'detail' => ($iTeach ? 'Teaching ' . $lr->learner->name : 'Learning from ' . $lr->teacher->name),
                'href' => route('sessions.index'),
            ];
        });

    $nextGroup = $myGroupSessions()
        ->where('status', 'scheduled')
        ->with(['skill.category', 'host'])
        ->withCount('participants')
        ->orderBy('scheduled_at')
        ->take(4)
        ->get()
        ->map(function ($session) use ($me) {
            return [
                'type' => 'Group',
                'topic' => $session->topic,
                'when' => $session->scheduled_at,
                'mode' => $session->mode,
                'detail' => ($session->host_id === $me->id ? 'You are the mentor' : 'Mentor: ' . $session->host->name)
                    . ' · ' . $session->participants_count . ' ' . \Illuminate\Support\Str::plural('student', $session->participants_count),
                'href' => route('group-sessions.show', $session),
            ];
        });

    $nextSessions = $nextGroup->concat($nextOneOnOne)->sortBy('when')->take(4)->values();

    // Reminder: my next session if it starts within the next 24 hours.
    $soon = $nextSessions->first(fn ($s) => $s['when']->isFuture() && $s['when']->lte(now()->addDay()));
    $soonIsUrgent = $soon && $soon['when']->lte(now()->addHour());

    // Sessions I can join that match my skills and level.
    $recommended = \App\Models\GroupSession::recommendedFor($me);

    $stats = [
        ['label' => 'Upcoming sessions', 'value' => $upcomingCount, 'icon' => 'calendar', 'tone' => 'bg-sky-100 text-sky-700', 'edge' => 'border-t-sky-400', 'href' => route('sessions.index'), 'link' => 'View sessions'],
        ['label' => 'Completed sessions', 'value' => $completedCount, 'icon' => 'check', 'tone' => 'bg-emerald-100 text-emerald-700', 'edge' => 'border-t-emerald-400', 'href' => route('sessions.index'), 'link' => 'See history'],
        ['label' => 'Pending requests', 'value' => $pendingCount, 'icon' => 'inbox', 'tone' => 'bg-amber-100 text-amber-700', 'edge' => 'border-t-amber-400', 'href' => route('requests.index'), 'link' => 'Review requests'],
        ['label' => 'Skills: teach / learn', 'value' => $teachCount . ' / ' . $learnCount, 'icon' => 'sparkles', 'tone' => 'bg-gold-100 text-gold-700', 'edge' => 'border-t-gold-400', 'href' => route('my-skills.index'), 'link' => 'Manage skills'],
    ];

    $actions = [
        ['href' => route('groups.index'), 'icon' => 'users', 'title' => 'Join a study group', 'text' => 'Learn with a group, separated by expertise level.'],
        ['href' => route('my-skills.index'), 'icon' => 'sparkles', 'title' => 'Add your skills', 'text' => 'List what you can teach and want to learn.'],
        ['href' => route('find-partners.index'), 'icon' => 'search', 'title' => 'Find a 1-on-1 partner', 'text' => 'See suggested matches or search by skill.'],
        ['href' => route('requests.index'), 'icon' => 'inbox', 'title' => 'Check your requests', 'text' => 'Accept, decline, or schedule a session.'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Home</h1>
        <p class="mt-1 text-sm text-slate-500">{{ now()->format('l, F j, Y') }}</p>
    </x-slot>

    <div class="space-y-6">

        {{-- Session reminder --}}
        @if ($soon)
            <a href="{{ $soon['href'] }}"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl px-5 py-4 shadow-md transition hover:shadow-lg {{ $soonIsUrgent ? 'bg-gradient-to-r from-rose-600 to-maroon-700 text-white' : 'bg-gradient-to-r from-gold-400 to-gold-300 text-maroon-900' }}">
                <span class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $soonIsUrgent ? 'bg-white/20' : 'bg-white/50' }}">
                        <x-icon name="clock" class="h-6 w-6" />
                    </span>
                    <span>
                        <span class="block text-xs font-bold uppercase tracking-wider opacity-80">{{ $soonIsUrgent ? 'Starting very soon' : 'Coming up' }}</span>
                        <span class="block font-semibold">
                            "{{ $soon['topic'] }}" starts {{ $soon['when']->diffForHumans(['parts' => 2]) }}
                            <span class="font-normal opacity-80">({{ $soon['when']->format('g:i A') }})</span>
                        </span>
                    </span>
                </span>
                <span class="inline-flex items-center gap-1 text-sm font-bold">Open <x-icon name="arrow-right" class="h-4 w-4" /></span>
            </a>
        @endif

        {{-- Welcome banner --}}
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-maroon-600 via-maroon-700 to-maroon-900 p-7 text-white shadow-md sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full bg-gold-400/20"></div>
            <div class="pointer-events-none absolute -bottom-20 right-24 h-48 w-48 rounded-full bg-white/10"></div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 lg:absolute lg:right-10 lg:top-1/2 lg:mt-0 lg:w-80 lg:-translate-y-1/2">
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur">
                    <p class="text-3xl font-bold">{{ $upcomingCount }}</p>
                    <p class="mt-1 text-xs text-maroon-100">Upcoming sessions</p>
                </div>
                <div class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur">
                    <p class="text-3xl font-bold">{{ $groupCount }}</p>
                    <p class="mt-1 text-xs text-maroon-100">My study groups</p>
                </div>
            </div>

            <div class="relative max-w-xl">
                <p class="text-sm font-medium text-maroon-100">Welcome back</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight">{{ $me->name }}</h2>
                <p class="mt-3 text-maroon-100">
                    Share what you know and learn what you want. Join a study group or host a group session.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('groups.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-maroon-700 shadow-sm transition hover:bg-maroon-50">
                        <x-icon name="users" class="h-4 w-4" />
                        Study groups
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

        {{-- Recommended for you --}}
        <x-panel title="Recommended for you" subtitle="Group sessions you can join that match the skills and level you listed.">
            <x-slot name="action">
                <a href="{{ route('groups.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">Browse groups</a>
            </x-slot>

            @if ($recommended->isEmpty())
                <x-empty-state icon="sparkles">
                    No matching sessions right now.
                    <a href="{{ route('my-skills.index') }}" class="font-medium text-maroon-600 hover:underline">Add skills you want to learn</a>
                    to get better suggestions.
                </x-empty-state>
            @else
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($recommended as $rec)
                        <div class="flex flex-col rounded-xl border border-maroon-100 bg-gradient-to-b from-white to-maroon-50/40 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <x-level-badge :level="$rec->level" />
                                <span class="text-xs font-semibold text-maroon-700">{{ $rec->scheduled_at->format('M j, g:i A') }}</span>
                            </div>
                            <a href="{{ route('group-sessions.show', $rec) }}" class="mt-2 font-semibold text-slate-900 hover:text-maroon-600 hover:underline">{{ $rec->topic }}</a>
                            <p class="text-sm text-slate-500">{{ $rec->skill->name }} &middot; Mentor: {{ $rec->host->name }}</p>
                            <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700">
                                <x-icon name="sparkles" class="h-3.5 w-3.5" /> {{ $rec->recommendReason($me) }}
                            </p>
                            <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                                <span class="text-xs text-slate-500">{{ $rec->max_participants - $rec->participants_count }} slots left</span>
                                <form method="POST" action="{{ route('group-sessions.join', $rec) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-maroon-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-maroon-500">
                                        <x-icon name="plus" class="h-4 w-4" /> Join
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-panel>

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Next sessions --}}
            <x-panel title="Next sessions" subtitle="Your closest upcoming sessions." class="lg:col-span-3">
                <x-slot name="action">
                    <a href="{{ route('sessions.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">View all</a>
                </x-slot>

                @if ($nextSessions->isEmpty())
                    <x-empty-state icon="calendar">
                        No upcoming sessions yet.
                        <a href="{{ route('groups.index') }}" class="font-medium text-maroon-600 hover:underline">Browse study groups</a>
                        to join a group session.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($nextSessions as $session)
                            <li>
                                <a href="{{ $session['href'] }}" class="-mx-2 flex items-center gap-4 rounded-xl px-2 py-4 transition hover:bg-maroon-50/50">
                                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-maroon-50 text-maroon-700">
                                        <span class="text-xs font-semibold uppercase">{{ $session['when']->format('M') }}</span>
                                        <span class="text-xl font-bold leading-none">{{ $session['when']->format('j') }}</span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $session['type'] === 'Group' ? 'bg-maroon-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                                {{ $session['type'] }}
                                            </span>
                                            <p class="truncate font-medium text-slate-900">{{ $session['topic'] }}</p>
                                        </div>
                                        <p class="truncate text-sm text-slate-500">
                                            {{ $session['detail'] }} &middot; {{ $session['when']->format('g:i A') }}
                                        </p>
                                    </div>

                                    <x-icon :name="$session['mode'] === 'online' ? 'video' : 'map-pin'" class="h-5 w-5 shrink-0 text-slate-400" />
                                </a>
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