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

    // Presentation only: greeting, labels and text.
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = explode(' ', trim($me->name))[0];

    $stats = [
        ['label' => 'Pending requests', 'value' => $pendingCount, 'href' => route('requests.index'), 'link' => 'Review requests', 'highlight' => $pendingCount > 0],
        ['label' => 'Upcoming sessions', 'value' => $upcomingCount, 'href' => route('sessions.index'), 'link' => 'View sessions', 'highlight' => false],
        ['label' => 'Completed sessions', 'value' => $completedCount, 'href' => route('sessions.index'), 'link' => 'See history', 'highlight' => false],
        ['label' => 'Skills: teach / learn', 'value' => $teachCount . ' / ' . $learnCount, 'href' => route('my-skills.index'), 'link' => 'Manage skills', 'highlight' => false],
    ];

    $shortcuts = [
        ['href' => route('my-skills.index'), 'title' => 'Add your skills', 'text' => 'List what you can teach and want to learn.'],
        ['href' => route('find-partners.index'), 'title' => 'Find partners', 'text' => 'See suggested matches or search by skill.'],
        ['href' => route('requests.index'), 'title' => 'Check your requests', 'text' => 'Accept, decline, or schedule a session.'],
    ];

    if ($teachCount === 0 && $learnCount === 0) {
        $nudge = "You haven't listed any skills yet. Add some so matching can start.";
    } elseif ($teachCount === 0) {
        $nudge = "You haven't listed a skill you can teach. Add one so others can find you.";
    } elseif ($learnCount === 0) {
        $nudge = "You haven't listed a skill you want to learn. Add one to get suggested matches.";
    } else {
        $nudge = null;
    }
@endphp

<x-app-layout>
    <div class="space-y-12">

        {{-- Masthead --}}
        <section class="border-t-4 border-maroon-700 pt-6">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-maroon-700">
                {{ now()->format('l, F j, Y') }}
            </p>

            <div class="mt-3 flex flex-wrap items-end justify-between gap-x-8 gap-y-5">
                <div>
                    <h1 class="font-serif text-4xl font-bold leading-tight text-slate-900 sm:text-5xl">
                        {{ $greeting }}, <span class="text-maroon-700">{{ $firstName }}.</span>
                    </h1>

                    <p class="mt-3 max-w-xl text-base text-slate-600">
                        @if ($pendingCount === 0 && $upcomingCount === 0)
                            Nothing is waiting on you right now. Find a partner to get your next session started.
                        @else
                            You have
                            <strong class="font-semibold text-slate-900">{{ $pendingCount }}</strong>
                            {{ \Illuminate\Support\Str::plural('request', $pendingCount) }} waiting for an answer and
                            <strong class="font-semibold text-slate-900">{{ $upcomingCount }}</strong>
                            upcoming {{ \Illuminate\Support\Str::plural('session', $upcomingCount) }}.
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-6">
                    <a href="{{ route('find-partners.index') }}"
                        class="inline-flex items-center rounded-md bg-maroon-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-maroon-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-maroon-600 focus-visible:ring-offset-2">
                        Find partners
                    </a>
                    <a href="{{ route('my-skills.index') }}"
                        class="text-sm font-semibold text-maroon-700 underline-offset-4 hover:underline">
                        Manage my skills
                    </a>
                </div>
            </div>
        </section>

        {{-- Overview: one band, four figures --}}
        <section aria-labelledby="overview-heading">
            <h2 id="overview-heading" class="sr-only">Overview</h2>

            <div class="grid grid-cols-2 gap-px border border-slate-200 bg-slate-200 lg:grid-cols-4">
                @foreach ($stats as $stat)
                    <a href="{{ $stat['href'] }}"
                        class="group bg-white px-5 py-5 transition hover:bg-maroon-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-maroon-600">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $stat['label'] }}</p>
                        <p class="mt-2 font-serif text-4xl font-bold {{ $stat['highlight'] ? 'text-maroon-700' : 'text-slate-900' }}">
                            {{ $stat['value'] }}
                        </p>
                        <p class="mt-1 text-sm text-slate-500 transition group-hover:text-maroon-700">
                            {{ $stat['link'] }} &rarr;
                        </p>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="grid gap-12 lg:grid-cols-12">

            {{-- Next sessions: an agenda --}}
            <section class="lg:col-span-7">
                <div class="flex items-baseline justify-between border-b border-slate-300 pb-2">
                    <h2 class="font-serif text-xl font-bold text-slate-900">Next sessions</h2>
                    <a href="{{ route('sessions.index') }}" class="text-sm font-medium text-maroon-700 hover:underline">
                        All sessions
                    </a>
                </div>

                @if ($nextSessions->isEmpty())
                    <div class="mt-5 border-l-2 border-gold-400 bg-white px-4 py-4 text-sm text-slate-600">
                        <p class="font-medium text-slate-900">No sessions on your calendar yet.</p>
                        <p class="mt-1">
                            Once a request is accepted, either of you can
                            <a href="{{ route('requests.index') }}" class="font-medium text-maroon-700 underline underline-offset-2">schedule a session</a>.
                        </p>
                    </div>
                @else
                    <ol class="divide-y divide-slate-200">
                        @foreach ($nextSessions as $session)
                            @php
                                $lr = $session->learningRequest;
                                $iAmTeacher = $lr->teacher_id === $me->id;
                                $other = $iAmTeacher ? $lr->learner : $lr->teacher;
                            @endphp

                            <li>
                                <a href="{{ route('sessions.index') }}"
                                    class="group flex gap-5 py-5 transition hover:bg-white/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-maroon-600">
                                    <div class="w-16 shrink-0 text-center">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-maroon-700">
                                            {{ $session->scheduled_at->format('D') }}
                                        </p>
                                        <p class="font-serif text-4xl font-bold leading-none text-slate-900">
                                            {{ $session->scheduled_at->format('j') }}
                                        </p>
                                        <p class="mt-1 text-xs uppercase tracking-wider text-slate-500">
                                            {{ $session->scheduled_at->format('M') }}
                                        </p>
                                    </div>

                                    <div class="min-w-0 flex-1 border-l border-slate-200 pl-5">
                                        @if ($session->scheduled_at->isToday())
                                            <p class="text-xs font-semibold uppercase tracking-wider text-maroon-700">Today</p>
                                        @elseif ($session->scheduled_at->isTomorrow())
                                            <p class="text-xs font-semibold uppercase tracking-wider text-maroon-700">Tomorrow</p>
                                        @endif

                                        <p class="truncate font-medium text-slate-900 transition group-hover:text-maroon-700">
                                            {{ $session->topic }}
                                        </p>
                                        <p class="mt-0.5 truncate text-sm text-slate-600">
                                            {{ $iAmTeacher ? 'Teaching' : 'Learning from' }} {{ $other->name }}
                                            &middot; {{ $lr->skill->name }}
                                        </p>
                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ $session->scheduled_at->format('g:i A') }}
                                            &middot; {{ $session->mode === 'online' ? 'Online' : 'In person' }}
                                        </p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Right column --}}
            <aside class="space-y-12 lg:col-span-5">

                <section>
                    <div class="border-b border-slate-300 pb-2">
                        <h2 class="font-serif text-xl font-bold text-slate-900">Needs your attention</h2>
                    </div>

                    <div class="mt-5 space-y-3">
                        @if ($pendingCount > 0)
                            <a href="{{ route('requests.index') }}"
                                class="block border-l-4 border-maroon-700 bg-white px-4 py-3 transition hover:bg-maroon-50">
                                <p class="font-medium text-slate-900">
                                    {{ $pendingCount }} {{ \Illuminate\Support\Str::plural('request', $pendingCount) }} waiting for your answer
                                </p>
                                <p class="mt-0.5 text-sm font-medium text-maroon-700">Review requests &rarr;</p>
                            </a>
                        @endif

                        @if ($nudge)
                            <a href="{{ route('my-skills.index') }}"
                                class="block border-l-4 border-gold-400 bg-white px-4 py-3 transition hover:bg-gold-50">
                                <p class="font-medium text-slate-900">{{ $nudge }}</p>
                                <p class="mt-0.5 text-sm font-medium text-gold-700">Update my skills &rarr;</p>
                            </a>
                        @endif

                        @if ($pendingCount === 0 && ! $nudge)
                            <p class="text-sm text-slate-500">You're all caught up. Nothing needs your attention.</p>
                        @endif
                    </div>
                </section>

                <section>
                    <div class="border-b border-slate-300 pb-2">
                        <h2 class="font-serif text-xl font-bold text-slate-900">Shortcuts</h2>
                    </div>

                    <ul class="divide-y divide-slate-200">
                        @foreach ($shortcuts as $shortcut)
                            <li>
                                <a href="{{ $shortcut['href'] }}"
                                    class="group flex items-baseline justify-between gap-4 py-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-maroon-600">
                                    <span>
                                        <span class="block font-medium text-slate-900 transition group-hover:text-maroon-700">
                                            {{ $shortcut['title'] }}
                                        </span>
                                        <span class="block text-sm text-slate-500">{{ $shortcut['text'] }}</span>
                                    </span>
                                    <span class="text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-maroon-700">&rarr;</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>

            </aside>
        </div>
    </div>
</x-app-layout>