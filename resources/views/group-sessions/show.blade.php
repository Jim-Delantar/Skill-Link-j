@php
    $isLink = \Illuminate\Support\Str::startsWith($session->location_or_link ?? '', ['http://', 'https://']);
    $count = $session->participants->count();
    $startsIn = $session->scheduled_at->isFuture() ? $session->scheduled_at->diffForHumans(['parts' => 2]) : null;
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('groups.show', $session->skill->category) }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; {{ $session->skill->category->name }} Group
        </a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $session->topic }}</h1>
            <x-level-badge :level="$session->level" />
            <x-status-badge :status="$session->status" />
        </div>
        <p class="mt-1 text-sm text-slate-500">
            {{ $session->skill->name }} &middot; {{ $session->scheduled_at->format('l, M j, Y \a\t g:i A') }}
            @if ($startsIn && $session->status === 'scheduled')
                &middot; starts {{ $startsIn }}
            @endif
        </p>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-flash />

            {{-- About --}}
            <x-panel title="About this session">
                <div class="flex flex-wrap items-center gap-4">
                    <x-avatar :user="$session->host" size="md" />
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-slate-500">Mentor</p>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($isHost)
                                <span class="font-semibold text-slate-900">You</span>
                            @else
                                <a href="{{ route('students.show', $session->host) }}" class="font-semibold text-slate-900 hover:text-maroon-600 hover:underline">{{ $session->host->name }}</a>
                            @endif
                            <x-verified-badge :user="$session->host" />
                            <x-rating-badge :count="(int) $session->host->ratings_received_count" :avg="$session->host->ratings_received_avg_rating" />
                        </div>
                    </div>
                </div>

                @if ($session->description)
                    <p class="mt-4 text-slate-700">{{ $session->description }}</p>
                @endif

                <div class="mt-4 grid gap-3 text-sm text-slate-600 sm:grid-cols-2">
                    <p class="flex items-center gap-2"><x-icon name="clock" class="h-4 w-4 text-slate-400" /> {{ $session->scheduled_at->format('D, M j, Y \a\t g:i A') }}</p>
                    <p class="flex items-center gap-2"><x-icon name="users" class="h-4 w-4 text-slate-400" /> {{ $count }} / {{ $session->max_participants }} joined</p>
                    <p class="flex items-center gap-2 sm:col-span-2">
                        <x-icon :name="$session->mode === 'online' ? 'video' : 'map-pin'" class="h-4 w-4 shrink-0 text-slate-400" />
                        <span>
                            {{ $session->mode === 'online' ? 'Online' : 'In person' }}:
                            @if ($isMember)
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
                </div>

                {{-- Join / leave for students who are not the mentor --}}
                @if (! $isHost && $session->status === 'scheduled')
                    <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
                        @if ($isParticipant)
                            <span class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">
                                <x-icon name="check" class="h-4 w-4" /> You joined
                            </span>
                            @if ($session->scheduled_at->isFuture())
                                <form method="POST" action="{{ route('group-sessions.leave', $session) }}" onsubmit="return confirm('Leave this session?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100">Leave</button>
                                </form>
                            @endif
                        @elseif ($joinProblem)
                            <span class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">{{ $joinProblem }}</span>
                        @else
                            <form method="POST" action="{{ route('group-sessions.join', $session) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-500">
                                    <x-icon name="plus" class="h-4 w-4" /> Join session
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </x-panel>

            {{-- Attendance (mentor) --}}
            @if ($isHost && $session->status === 'scheduled')
                <x-panel title="Attendance" subtitle="Check who showed up, then complete the session. Only students marked present can rate you." id="attendance">
                    @if ($session->scheduled_at->isFuture())
                        <x-empty-state icon="clock">You can take attendance once the session starts ({{ $startsIn }}).</x-empty-state>
                    @else
                        <form method="POST" action="{{ route('group-sessions.complete', $session) }}" class="space-y-4"
                            onsubmit="return confirm('Complete this session with the attendance you checked?')">
                            @csrf
                            @method('PATCH')

                            @if ($session->participants->isEmpty())
                                <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">Nobody joined this session. You can still mark it completed.</p>
                            @else
                                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                    @foreach ($session->participants as $participant)
                                        <li>
                                            <label class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-slate-50">
                                                <input type="checkbox" name="attended[]" value="{{ $participant->id }}" checked
                                                    class="h-5 w-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                <x-avatar :user="$participant" size="sm" />
                                                <span class="text-sm font-medium text-slate-900">{{ $participant->name }}</span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="text-xs text-slate-500">Uncheck students who did not attend.</p>
                            @endif

                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                                <x-icon name="check" class="h-4 w-4" /> Save attendance &amp; complete session
                            </button>
                        </form>
                    @endif
                </x-panel>
            @endif

            {{-- Materials --}}
            @if ($isMember || $me->isAdmin())
                <x-panel title="Session materials" subtitle="Slides, notes, and links from the mentor to review anytime.">
                    @if ($session->materials->isEmpty())
                        <x-empty-state icon="document">
                            {{ $isHost ? 'Share your slides or notes so learners can review later.' : 'The mentor has not shared any materials yet.' }}
                        </x-empty-state>
                    @else
                        <ul class="space-y-3">
                            @foreach ($session->materials as $material)
                                <li class="flex items-center gap-3 rounded-xl border border-slate-200 p-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-maroon-600 text-gold-300">
                                        <x-icon :name="$material->file_path ? 'document' : 'link'" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-medium text-slate-900">{{ $material->title }}</p>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ $material->file_path ? $material->fileName() : $material->link }} &middot; {{ $material->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                    @if ($material->file_path)
                                        <a href="{{ route('materials.file', $material) }}" class="rounded-lg bg-maroon-50 px-3 py-1.5 text-sm font-semibold text-maroon-700 hover:bg-maroon-100">Download</a>
                                    @else
                                        <a href="{{ $material->link }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-maroon-50 px-3 py-1.5 text-sm font-semibold text-maroon-700 hover:bg-maroon-100">Open</a>
                                    @endif
                                    @if ($isHost)
                                        <form method="POST" action="{{ route('materials.destroy', $material) }}" onsubmit="return confirm('Remove this material?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-1.5 text-rose-600 hover:bg-rose-50" aria-label="Remove {{ $material->title }}">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($isHost && $session->status !== 'cancelled')
                        <form method="POST" action="{{ route('materials.store', $session) }}" enctype="multipart/form-data"
                            class="mt-5 space-y-3 rounded-xl bg-maroon-50/60 p-4 ring-1 ring-maroon-100">
                            @csrf
                            <p class="text-sm font-semibold text-maroon-900">Share a material</p>
                            <input type="text" name="title" maxlength="150" value="{{ old('title') }}" placeholder="Title, e.g. Slides: Python loops"
                                class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('title') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            <input type="url" name="link" maxlength="255" value="{{ old('link') }}" placeholder="Link (Google Slides, GitHub, YouTube...)"
                                class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('link') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            <input type="file" name="file"
                                class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:border-0 file:bg-maroon-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                            <p class="text-xs text-slate-500">or upload a file: PDF, PowerPoint, Word, Excel, ZIP, or image, up to 10 MB.</p>
                            @error('file') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-maroon-600 px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-500">
                                <x-icon name="plus" class="h-4 w-4" /> Share
                            </button>
                        </form>
                    @endif
                </x-panel>
            @endif
        </div>

        {{-- Side column --}}
        <div class="space-y-6">
            {{-- Rating --}}
            @if ($session->status === 'completed' && $isParticipant)
                <x-panel title="Your rating">
                    @if ($myRating)
                        <p class="text-sm text-slate-600">You rated {{ $session->host->name }}:</p>
                        <p class="mt-1 text-2xl">
                            @for ($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $myRating->rating ? 'text-amber-500' : 'text-slate-200' }}">&#9733;</span>
                            @endfor
                        </p>
                    @elseif ($canRate)
                        <a href="{{ route('group-sessions.rate', $session) }}"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-400">
                            <span>&#9733;</span> Rate {{ $session->host->name }}
                        </a>
                    @else
                        <p class="rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-600">The mentor did not mark you as present, so you can't rate this session.</p>
                    @endif
                </x-panel>
            @endif

            @if ($isHost && $session->status === 'completed')
                <x-panel title="Feedback">
                    <p class="text-sm text-slate-600">{{ $ratingCount }} of {{ $session->participants->where('pivot.attended', true)->count() }} attendees rated you.</p>
                </x-panel>
            @endif

            {{-- Who joined --}}
            <x-panel title="Who joined" :subtitle="$count . ' of ' . $session->max_participants . ' slots taken'">
                @if ($session->participants->isEmpty())
                    <p class="text-sm text-slate-500">Nobody has joined yet.</p>
                @else
                    <ul class="space-y-2.5">
                        @foreach ($session->participants as $participant)
                            <li class="flex items-center gap-2.5">
                                <x-avatar :user="$participant" size="sm" />
                                <span class="min-w-0 flex-1 truncate text-sm text-slate-800">{{ $participant->id === $me->id ? 'You' : $participant->name }}</span>
                                @if ($session->status === 'completed' && ($isHost || $me->isAdmin()))
                                    @if ($participant->pivot->attended)
                                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-700">Present</span>
                                    @else
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-slate-500">Absent</span>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            {{-- Report --}}
            @unless ($isHost || $me->isAdmin())
                <a href="{{ route('reports.create', ['session' => $session->id]) }}"
                    class="flex items-center justify-center gap-2 rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 shadow-sm hover:bg-rose-50">
                    <x-icon name="flag" class="h-4 w-4" /> Report this session
                </a>
            @endunless
        </div>
    </div>
</x-app-layout>
