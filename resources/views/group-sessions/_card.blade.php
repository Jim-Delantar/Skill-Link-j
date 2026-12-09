{{-- One group session card. Needs $session (with skill, host, participants loaded) and $me. --}}
@php
    $isHost = $session->host_id === $me->id;
    $joined = $session->participants->contains('id', $me->id);
    $count = $session->participants->count();
    $slotsLeft = max(0, $session->max_participants - $count);
    $isLink = \Illuminate\Support\Str::startsWith($session->location_or_link ?? '', ['http://', 'https://']);
    $problem = (! $isHost && ! $joined) ? $session->joinProblem($me) : null;
@endphp

<li class="rounded-xl border border-slate-200 p-4">
    <div class="flex items-start gap-4">
        <div class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-maroon-50 text-maroon-700">
            <span class="text-xs font-semibold uppercase">{{ $session->scheduled_at->format('M') }}</span>
            <span class="text-xl font-bold leading-none">{{ $session->scheduled_at->format('j') }}</span>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <a href="{{ route('group-sessions.show', $session) }}" class="font-semibold text-slate-900 hover:text-maroon-600 hover:underline">{{ $session->topic }}</a>
                    <p class="text-sm text-slate-500">
                        {{ $session->skill->name }} &middot; Mentor:
                        @if ($isHost)
                            <span class="font-medium text-slate-700">You</span>
                        @else
                            <a href="{{ route('students.show', $session->host) }}" class="font-medium text-maroon-600 hover:underline">{{ $session->host->name }}</a>
                            <x-verified-badge :user="$session->host" class="ml-1 align-middle" />
                        @endif
                    </p>
                </div>
                <x-level-badge :level="$session->level" />
            </div>

            @if ($session->description)
                <p class="mt-2 text-sm text-slate-600">{{ $session->description }}</p>
            @endif

            <div class="mt-3 space-y-1.5 text-sm text-slate-600">
                <p class="flex items-center gap-2">
                    <x-icon name="clock" class="h-4 w-4 text-slate-400" />
                    {{ $session->scheduled_at->format('D, M j, Y \a\t g:i A') }}
                </p>
                <p class="flex items-center gap-2">
                    <x-icon :name="$session->mode === 'online' ? 'video' : 'map-pin'" class="h-4 w-4 text-slate-400" />
                    <span>
                        {{ $session->mode === 'online' ? 'Online' : 'In person' }}:
                        @if ($isHost || $joined)
                            @if ($isLink)
                                <a href="{{ $session->location_or_link }}" target="_blank" rel="noopener noreferrer" class="break-all text-maroon-600 hover:underline">{{ $session->location_or_link }}</a>
                            @else
                                {{ $session->location_or_link }}
                            @endif
                        @else
                            <span class="text-slate-400">shown after you join</span>
                        @endif
                    </span>
                </p>
                <p class="flex items-center gap-2">
                    <x-icon name="users" class="h-4 w-4 text-slate-400" />
                    {{ $count }} / {{ $session->max_participants }} joined
                    @if ($slotsLeft === 0)
                        <span class="rounded bg-rose-50 px-1.5 py-0.5 text-xs font-semibold text-rose-700">Full</span>
                    @else
                        <span class="text-slate-400">({{ $slotsLeft }} {{ \Illuminate\Support\Str::plural('slot', $slotsLeft) }} left)</span>
                    @endif
                </p>
            </div>

            @if ($count > 0)
                <div class="mt-3 flex items-center gap-1">
                    @foreach ($session->participants->take(8) as $participant)
                        <x-avatar :user="$participant" size="sm" title="{{ $participant->name }}" />
                    @endforeach
                    @if ($count > 8)
                        <span class="ml-1 text-xs text-slate-500">+{{ $count - 8 }} more</span>
                    @endif
                </div>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-3">
                @if ($isHost)
                    @if ($session->scheduled_at->isPast())
                        <a href="{{ route('group-sessions.show', $session) }}#attendance"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                            <x-icon name="check" class="h-4 w-4" />
                            Mark attendance &amp; complete
                        </a>
                    @else
                        <span class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">You can mark it completed once it starts.</span>
                    @endif

                    <form method="POST" action="{{ route('group-sessions.cancel', $session) }}" onsubmit="return confirm('Cancel this group session for everyone?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                            Cancel session
                        </button>
                    </form>
                @elseif ($joined)
                    <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">
                        <x-icon name="check" class="h-4 w-4" />
                        You joined
                    </span>
                    @if ($session->scheduled_at->isFuture())
                        <form method="POST" action="{{ route('group-sessions.leave', $session) }}" onsubmit="return confirm('Leave this session?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100">
                                Leave
                            </button>
                        </form>
                    @endif
                @elseif ($problem)
                    <span class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">{{ $problem }}</span>
                @else
                    <form method="POST" action="{{ route('group-sessions.join', $session) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            <x-icon name="plus" class="h-4 w-4" />
                            Join session
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</li>
