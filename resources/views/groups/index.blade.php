@php
    $levelStyles = [
        'advanced' => 'bg-maroon-100 text-maroon-800',
        'intermediate' => 'bg-gold-100 text-gold-800',
        'beginner' => 'bg-sky-100 text-sky-800',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Study Groups</h1>
        <p class="mt-1 text-sm text-slate-500">
            Students are grouped by field and separated by expertise level. Join a group session led by a mentor.
        </p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        {{-- Completed sessions waiting for my rating --}}
        @if ($toRate->isNotEmpty())
            <x-panel title="Rate your mentors" subtitle="These group sessions are done. Tell others how they went.">
                <ul class="divide-y divide-slate-100">
                    @foreach ($toRate as $session)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $session->topic }}</p>
                                <p class="text-sm text-slate-500">
                                    {{ $session->skill->name }} &middot; Mentor: {{ $session->host->name }}
                                    &middot; {{ $session->scheduled_at->format('M j, Y') }}
                                </p>
                            </div>
                            <a href="{{ route('group-sessions.rate', $session) }}"
                                class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-400">
                                <span>&#9733;</span>
                                Rate {{ $session->host->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endif

        {{-- My upcoming group sessions --}}
        <x-panel title="My group sessions" subtitle="Sessions you are leading or have joined.">
            <x-slot name="action">
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $mySessions->count() }}</span>
            </x-slot>

            @if ($mySessions->isEmpty())
                <x-empty-state icon="users">
                    You have no upcoming group sessions. Open a group below to join one or host your own.
                </x-empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($mySessions as $session)
                        <li class="flex items-center gap-4 py-3">
                            <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-maroon-50 text-maroon-700">
                                <span class="text-xs font-semibold uppercase">{{ $session->scheduled_at->format('M') }}</span>
                                <span class="text-xl font-bold leading-none">{{ $session->scheduled_at->format('j') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-slate-900">{{ $session->topic }}</p>
                                <p class="truncate text-sm text-slate-500">
                                    {{ $session->skill->name }} &middot; {{ $session->levelLabel() }}
                                    &middot; {{ $session->scheduled_at->format('g:i A') }}
                                    &middot; {{ $session->participants_count }}/{{ $session->max_participants }} joined
                                </p>
                            </div>
                            <span class="hidden rounded-full px-2.5 py-1 text-xs font-semibold sm:inline-flex {{ $session->host_id === $me->id ? 'bg-gold-100 text-gold-800' : 'bg-sky-50 text-sky-700' }}">
                                {{ $session->host_id === $me->id ? 'You are the mentor' : 'Joined' }}
                            </span>
                            <a href="{{ route('groups.show', $session->skill->category) }}"
                                class="text-sm font-medium text-maroon-600 hover:underline">Open</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        {{-- All groups --}}
        <div>
            <h2 class="mb-3 text-lg font-semibold text-maroon-900">All groups</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($groups as $group)
                    <a href="{{ route('groups.show', $group['category']) }}"
                        class="group flex flex-col rounded-2xl border border-maroon-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-maroon-300 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-maroon-600 text-white">
                                    <x-icon name="users" class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="font-semibold text-slate-900">{{ $group['category']->name }} Group</p>
                                    <p class="text-xs text-slate-500">{{ $group['category']->skills_count }} skills</p>
                                </div>
                            </div>
                            @if ($group['isMember'])
                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">Member</span>
                            @endif
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-slate-50 py-2">
                                <p class="text-lg font-bold text-maroon-900">{{ $group['members'] }}</p>
                                <p class="text-[11px] text-slate-500">Members</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 py-2">
                                <p class="text-lg font-bold text-maroon-900">{{ $group['mentors'] }}</p>
                                <p class="text-[11px] text-slate-500">Mentors</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 py-2">
                                <p class="text-lg font-bold text-maroon-900">{{ $group['upcoming'] }}</p>
                                <p class="text-[11px] text-slate-500">Upcoming</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($group['levels'] as $level => $count)
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $levelStyles[$level] }}">
                                    {{ ucfirst($level) }}: {{ $count }}
                                </span>
                            @endforeach
                        </div>

                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-maroon-600 group-hover:underline">
                            Open group
                            <x-icon name="arrow-right" class="h-4 w-4" />
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
