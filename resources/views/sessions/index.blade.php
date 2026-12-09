@php
    $sections = [
        [
            'title' => 'Upcoming sessions',
            'items' => $upcoming,
            'groups' => $groupUpcoming,
            'empty' => 'No upcoming sessions. Join a group session in Study Groups, or schedule one from an accepted request.',
            'icon' => 'calendar',
        ],
        [
            'title' => 'Completed sessions',
            'items' => $completed,
            'groups' => $groupCompleted,
            'empty' => 'No completed sessions yet.',
            'icon' => 'check',
        ],
        [
            'title' => 'Cancelled sessions',
            'items' => $cancelled,
            'groups' => $groupCancelled,
            'empty' => 'No cancelled sessions.',
            'icon' => 'x',
        ],
    ];

    $tileStyles = [
        'scheduled' => 'bg-maroon-50 text-maroon-700',
        'completed' => 'bg-emerald-50 text-emerald-700',
        'cancelled' => 'bg-slate-100 text-slate-500',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Sessions</h1>
        <p class="mt-1 text-sm text-slate-500">All your group and one-on-one sessions in one place.</p>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <x-flash />

        @foreach ($sections as $section)
            <x-panel :title="$section['title']">
                <x-slot name="action">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                        {{ $section['items']->count() + $section['groups']->count() }}
                    </span>
                </x-slot>

                @if ($section['items']->isEmpty() && $section['groups']->isEmpty())
                    <x-empty-state :icon="$section['icon']">{{ $section['empty'] }}</x-empty-state>
                @else
                    <ul class="space-y-4">
                        {{-- Group sessions --}}
                        @foreach ($section['groups'] as $group)
                            @php
                                $iAmHost = $group->host_id === $me->id;
                                $myGroupRating = $group->ratings->firstWhere('rater_id', $me->id);
                                $groupIsLink = \Illuminate\Support\Str::startsWith($group->location_or_link ?? '', ['http://', 'https://']);
                            @endphp

                            <li class="rounded-xl border border-slate-200 p-4">
                                <div class="flex items-start gap-4">
                                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $tileStyles[$group->status] }}">
                                        <span class="text-xs font-semibold uppercase">{{ $group->scheduled_at->format('M') }}</span>
                                        <span class="text-xl font-bold leading-none">{{ $group->scheduled_at->format('j') }}</span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="rounded bg-maroon-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Group</span>
                                                    <a href="{{ route('group-sessions.show', $group) }}" class="font-semibold text-slate-900 hover:text-maroon-600 hover:underline">{{ $group->topic }}</a>
                                                </div>
                                                <p class="mt-0.5 text-sm text-slate-500">
                                                    {{ $group->skill->name }} &middot;
                                                    @if ($iAmHost)
                                                        You are the mentor
                                                    @else
                                                        Mentor:
                                                        <a href="{{ route('students.show', $group->host) }}"
                                                            class="font-medium text-maroon-600 hover:underline">{{ $group->host->name }}</a>
                                                    @endif
                                                    &middot; {{ $group->participants_count }} {{ \Illuminate\Support\Str::plural('student', $group->participants_count) }}
                                                </p>
                                            </div>

                                            <div class="flex items-center gap-2">
                                                <x-level-badge :level="$group->level" />
                                                <x-status-badge :status="$group->status" />
                                            </div>
                                        </div>

                                        <div class="mt-3 space-y-1.5 text-sm text-slate-600">
                                            <p class="flex items-center gap-2">
                                                <x-icon name="clock" class="h-4 w-4 text-slate-400" />
                                                {{ $group->scheduled_at->format('D, M j, Y \a\t g:i A') }}
                                            </p>
                                            <p class="flex items-center gap-2">
                                                <x-icon :name="$group->mode === 'online' ? 'video' : 'map-pin'" class="h-4 w-4 text-slate-400" />
                                                <span>
                                                    {{ $group->mode === 'online' ? 'Online' : 'In person' }}:
                                                    @if ($groupIsLink)
                                                        <a href="{{ $group->location_or_link }}" target="_blank" rel="noopener noreferrer"
                                                            class="break-all text-maroon-600 hover:underline">{{ $group->location_or_link }}</a>
                                                    @else
                                                        {{ $group->location_or_link }}
                                                    @endif
                                                </span>
                                            </p>
                                        </div>

                                        <div class="mt-4 flex flex-wrap items-center gap-3">
                                            @if ($group->status === 'scheduled')
                                                <a href="{{ route('group-sessions.show', $group) }}"
                                                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                                                    {{ $iAmHost && $group->scheduled_at->isPast() ? 'Mark attendance & complete' : 'Open session' }}
                                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                                </a>
                                            @elseif ($group->status === 'completed' && ! $iAmHost)
                                                @if ($myGroupRating)
                                                    <p class="inline-flex items-center gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                                        You rated {{ $group->host->name }}:
                                                        <span>
                                                            @for ($i = 1; $i <= 5; $i++)
                                                                <span class="{{ $i <= $myGroupRating->rating ? 'text-amber-500' : 'text-amber-200' }}">&#9733;</span>
                                                            @endfor
                                                        </span>
                                                    </p>
                                                @elseif (! $attendedIds->contains($group->id))
                                                    <p class="rounded-xl bg-slate-100 px-3 py-2 text-sm text-slate-600">
                                                        The mentor did not mark you as present, so you can't rate this session.
                                                    </p>
                                                @else
                                                    <a href="{{ route('group-sessions.rate', $group) }}"
                                                        class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-400">
                                                        <span>&#9733;</span>
                                                        Rate {{ $group->host->name }}
                                                    </a>
                                                @endif
                                            @elseif ($group->status === 'completed')
                                                <p class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                                                    {{ $group->ratings->count() }} of {{ $group->participants_count }} students rated you
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach

                        {{-- One-on-one sessions --}}
                        @foreach ($section['items'] as $item)
                            @php
                                $lr = $item->learningRequest;
                                $iAmTeacher = $lr->teacher_id === $me->id;
                                $other = $iAmTeacher ? $lr->learner : $lr->teacher;
                                $isLink = \Illuminate\Support\Str::startsWith($item->location_or_link ?? '', ['http://', 'https://']);
                            @endphp

                            <li class="rounded-xl border border-slate-200 p-4">
                                <div class="flex items-start gap-4">
                                    <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $tileStyles[$item->status] }}">
                                        <span class="text-xs font-semibold uppercase">{{ $item->scheduled_at->format('M') }}</span>
                                        <span class="text-xl font-bold leading-none">{{ $item->scheduled_at->format('j') }}</span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-700">1-on-1</span>
                                                    <p class="font-semibold text-slate-900">{{ $item->topic }}</p>
                                                </div>
                                                <p class="text-sm text-slate-500">
                                                    {{ $lr->skill->name }} &middot;
                                                    @if ($iAmTeacher)
                                                        You are teaching
                                                        <a href="{{ route('students.show', $other) }}"
                                                            class="font-medium text-maroon-600 hover:underline">{{ $other->name }}</a>
                                                    @else
                                                        <a href="{{ route('students.show', $other) }}"
                                                            class="font-medium text-maroon-600 hover:underline">{{ $other->name }}</a>
                                                        is teaching you
                                                    @endif
                                                </p>
                                            </div>

                                            <x-status-badge :status="$item->status" />
                                        </div>

                                        <div class="mt-3 space-y-1.5 text-sm text-slate-600">
                                            <p class="flex items-center gap-2">
                                                <x-icon name="clock" class="h-4 w-4 text-slate-400" />
                                                {{ $item->scheduled_at->format('D, M j, Y \a\t g:i A') }}
                                            </p>
                                            <p class="flex items-center gap-2">
                                                <x-icon :name="$item->mode === 'online' ? 'video' : 'map-pin'" class="h-4 w-4 text-slate-400" />
                                                <span>
                                                    {{ $item->mode === 'online' ? 'Online' : 'In person' }}:
                                                    @if ($isLink)
                                                        <a href="{{ $item->location_or_link }}" target="_blank" rel="noopener noreferrer"
                                                            class="break-all text-maroon-600 hover:underline">{{ $item->location_or_link }}</a>
                                                    @else
                                                        {{ $item->location_or_link }}
                                                    @endif
                                                </span>
                                            </p>
                                        </div>

                                        @if ($item->status === 'scheduled')
                                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                                @if ($item->scheduled_at->isPast())
                                                    <form method="POST" action="{{ route('sessions.complete', $item) }}"
                                                        onsubmit="return confirm('Mark this session as completed?')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                                            <x-icon name="check" class="h-4 w-4" />
                                                            Mark as completed
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                                        You can mark it completed once it starts.
                                                    </span>
                                                @endif

                                                <form method="POST" action="{{ route('sessions.cancel', $item) }}"
                                                    onsubmit="return confirm('Cancel this session?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                                        Cancel session
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        @if ($item->status === 'completed')
                                            @php $myRating = $item->ratings->firstWhere('rater_id', $me->id); @endphp

                                            <div class="mt-4">
                                                @if ($myRating)
                                                    <p class="inline-flex items-center gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
                                                        You rated {{ $other->name }}:
                                                        <span>
                                                            @for ($i = 1; $i <= 5; $i++)
                                                                <span class="{{ $i <= $myRating->rating ? 'text-amber-500' : 'text-amber-200' }}">&#9733;</span>
                                                            @endfor
                                                        </span>
                                                    </p>
                                                @else
                                                    <a href="{{ route('ratings.create', $item) }}"
                                                        class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-400">
                                                        <span>&#9733;</span>
                                                        Rate {{ $other->name }}
                                                    </a>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        @endforeach
    </div>
</x-app-layout>