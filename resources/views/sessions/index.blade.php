@php
    $sections = [
        [
            'title' => 'Upcoming sessions',
            'items' => $upcoming,
            'empty' => 'No upcoming sessions. Schedule one from an accepted request.',
            'icon' => 'calendar',
        ],
        [
            'title' => 'Completed sessions',
            'items' => $completed,
            'empty' => 'No completed sessions yet.',
            'icon' => 'check',
        ],
        [
            'title' => 'Cancelled sessions',
            'items' => $cancelled,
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
        <p class="mt-1 text-sm text-slate-500">Your upcoming, completed, and cancelled skill-sharing sessions.</p>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <x-flash />

        @foreach ($sections as $section)
            <x-panel :title="$section['title']">
                <x-slot name="action">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                        {{ $section['items']->count() }}
                    </span>
                </x-slot>

                @if ($section['items']->isEmpty())
                    <x-empty-state :icon="$section['icon']">{{ $section['empty'] }}</x-empty-state>
                @else
                    <ul class="space-y-4">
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
                                                <p class="font-semibold text-slate-900">{{ $item->topic }}</p>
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