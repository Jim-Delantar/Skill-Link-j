@php
    $tierInfo = [
        'advanced' => ['title' => 'Advanced', 'hint' => 'Experienced members. Most mentors come from here.', 'style' => 'border-t-maroon-600', 'chip' => 'bg-maroon-100 text-maroon-800'],
        'intermediate' => ['title' => 'Intermediate', 'hint' => 'Know the basics and are building on them.', 'style' => 'border-t-gold-400', 'chip' => 'bg-gold-100 text-gold-800'],
        'beginner' => ['title' => 'Beginner', 'hint' => 'Just starting out.', 'style' => 'border-t-sky-400', 'chip' => 'bg-sky-100 text-sky-800'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('groups.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; All study groups
        </a>
        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $category->name }} Group</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $memberCount }} {{ \Illuminate\Support\Str::plural('member', $memberCount) }}
                    &middot; members are separated by expertise level
                </p>
            </div>

            @if ($canHost)
                <a href="{{ route('group-sessions.create', $category) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-gold-400 px-4 py-2.5 text-sm font-bold text-maroon-900 shadow-sm transition hover:bg-gold-300">
                    <x-icon name="plus" class="h-4 w-4" />
                    Host a group session
                </a>
            @endif
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        @unless ($isMember)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gold-300 bg-gold-50 px-4 py-3 text-sm text-gold-900">
                <p>You are not in this group yet. Add a {{ $category->name }} skill to My Skills to become a member.</p>
                <a href="{{ route('my-skills.index') }}" class="font-semibold text-maroon-700 hover:underline">Go to My Skills</a>
            </div>
        @endunless

        {{-- Filter by skill --}}
        {{-- On phones this row scrolls sideways instead of wrapping into many lines. --}}
        <nav class="-mx-4 flex items-center gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0" aria-label="Filter by skill">
            <a href="{{ route('groups.show', $category) }}"
                class="shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium transition {{ $skillId === 0 ? 'bg-maroon-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                All skills
            </a>
            @foreach ($category->skills as $skill)
                <a href="{{ route('groups.show', [$category, 'skill' => $skill->id]) }}"
                    class="shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium transition {{ $skillId === $skill->id ? 'bg-maroon-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $skill->name }}
                </a>
            @endforeach
        </nav>

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Group sessions --}}
            <div class="space-y-6 lg:col-span-3">
                <x-panel title="Upcoming group sessions" subtitle="One mentor, many learners. Join the ones that match your level.">
                    @if ($upcoming->isEmpty())
                        <x-empty-state icon="calendar">
                            No group sessions yet.
                            @if ($canHost)
                                Be the first to host one.
                            @endif
                        </x-empty-state>
                    @else
                        <ul class="space-y-4">
                            @foreach ($upcoming as $session)
                                @include('group-sessions._card', ['session' => $session, 'me' => $me])
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                @if ($past->isNotEmpty())
                    <x-panel title="Recently completed">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($past as $session)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">{{ $session->topic }}</p>
                                        <p class="text-sm text-slate-500">
                                            {{ $session->skill->name }} &middot; Mentor: {{ $session->host->name }}
                                            &middot; {{ $session->participants_count }} attended
                                        </p>
                                    </div>
                                    <span class="text-sm text-slate-400">{{ $session->scheduled_at->format('M j, Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </x-panel>
                @endif
            </div>

            {{-- Members by level --}}
            <div class="space-y-4 lg:col-span-2">
                @foreach ($tiers as $level => $members)
                    <section class="rounded-2xl border border-maroon-100 border-t-4 {{ $tierInfo[$level]['style'] }} bg-white shadow-sm">
                        <header class="flex items-start justify-between gap-3 px-5 pt-4">
                            <div>
                                <h3 class="font-semibold text-maroon-900">{{ $tierInfo[$level]['title'] }}</h3>
                                <p class="text-xs text-slate-500">{{ $tierInfo[$level]['hint'] }}</p>
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tierInfo[$level]['chip'] }}">{{ $members->count() }}</span>
                        </header>

                        <div class="p-5 pt-3">
                            @if ($members->isEmpty())
                                <p class="rounded-xl bg-slate-50 px-3 py-3 text-center text-sm text-slate-500">No {{ $level }} members yet.</p>
                            @else
                                <ul class="space-y-3">
                                    @foreach ($members as $row)
                                        <li class="flex items-start gap-3">
                                            <x-avatar :user="$row['user']" size="sm" />
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if ($row['user']->id === $me->id)
                                                        <span class="text-sm font-semibold text-slate-900">You</span>
                                                    @else
                                                        <a href="{{ route('students.show', $row['user']) }}"
                                                            class="text-sm font-semibold text-slate-900 hover:text-maroon-600 hover:underline">{{ $row['user']->name }}</a>
                                                    @endif
                                                    @if ($row['teaches']->isNotEmpty())
                                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">Mentor</span>
                                                    @endif
                                                    <x-verified-badge :user="$row['user']" :label="false" />
                                                    <x-rating-badge :count="$row['user']->ratings_received_count" :avg="$row['user']->ratings_received_avg_rating" />
                                                </div>
                                                <p class="mt-0.5 text-xs text-slate-500">
                                                    @if ($row['teaches']->isNotEmpty())
                                                        Teaches: {{ $row['teaches']->pluck('skill.name')->join(', ') }}
                                                    @endif
                                                    @if ($row['teaches']->isNotEmpty() && $row['learns']->isNotEmpty())
                                                        <br>
                                                    @endif
                                                    @if ($row['learns']->isNotEmpty())
                                                        Learning: {{ $row['learns']->pluck('skill.name')->join(', ') }}
                                                    @endif
                                                </p>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
