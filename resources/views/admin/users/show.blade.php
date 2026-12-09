@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">&larr; All students</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $student->name }}</h1>
            <x-verified-badge :user="$student" />
        </div>
        <p class="mt-1 text-sm text-slate-500">
            {{ $student->email }} &middot; {{ $student->course ?: 'No course' }}@if ($student->year_level), Year {{ $student->year_level }}@endif
            &middot; joined {{ $student->created_at->format('M j, Y') }}
        </p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Skills listed', $skills->count(), 'sparkles', 'border-t-gold-400'],
                ['Sessions hosted', $hosted->count(), 'calendar', 'border-t-maroon-600'],
                ['Sessions joined', $joined->count(), 'users', 'border-t-sky-400'],
                ['Average rating', $student->ratings_received_count ? number_format($student->ratings_received_avg_rating, 1) . ' (' . $student->ratings_received_count . ')' : '-', 'star', 'border-t-amber-400'],
            ] as [$label, $value, $icon, $edge])
                <div class="rounded-2xl border border-maroon-200 border-t-4 {{ $edge }} bg-white p-5 shadow-md">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                        <x-icon :name="$icon" class="h-5 w-5 text-maroon-400" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-maroon-900">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-panel title="Skills">
                @if ($skills->isEmpty())
                    <x-empty-state icon="sparkles">No skills listed.</x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($skills as $entry)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div>
                                    <p class="font-medium text-slate-900">{{ $entry->skill->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $entry->skill->category->name }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $entry->type === 'teach' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                                        {{ $entry->type === 'teach' ? 'Teaches' : 'Learning' }}
                                    </span>
                                    <x-level-badge :level="$entry->level" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel title="Credentials">
                <x-slot name="action">
                    <a href="{{ route('admin.credentials.index', ['status' => 'all']) }}" class="text-sm font-medium text-maroon-600 hover:underline">Review page</a>
                </x-slot>
                @if ($credentials->isEmpty())
                    <x-empty-state icon="badge-check">No proof submitted.</x-empty-state>
                @else
                    <ul class="space-y-3">
                        @foreach ($credentials as $credential)
                            <li class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 p-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-slate-900">{{ $credential->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $credential->skill->name }} &middot; {{ $credential->typeLabel() }}</p>
                                    <div class="mt-1 flex gap-3 text-xs">
                                        @if ($credential->link)
                                            <a href="{{ $credential->link }}" target="_blank" rel="noopener noreferrer" class="text-maroon-600 hover:underline">Link</a>
                                        @endif
                                        @if ($credential->file_path)
                                            <a href="{{ route('credentials.file', $credential) }}" target="_blank" class="text-maroon-600 hover:underline">File</a>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusStyles[$credential->status] }}">{{ ucfirst($credential->status) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel title="Group sessions">
                @if ($hosted->isEmpty() && $joined->isEmpty())
                    <x-empty-state icon="calendar">No group sessions yet.</x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($hosted as $session)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $session->topic }}</p>
                                    <p class="text-xs text-slate-500">Mentor &middot; {{ $session->skill->name }} &middot; {{ $session->participants_count }} joined &middot; {{ $session->scheduled_at->format('M j, Y') }}</p>
                                </div>
                                <x-status-badge :status="$session->status" />
                            </li>
                        @endforeach
                        @foreach ($joined as $session)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $session->topic }}</p>
                                    <p class="text-xs text-slate-500">Participant &middot; {{ $session->skill->name }} &middot; mentor {{ $session->host->name }} &middot; {{ $session->scheduled_at->format('M j, Y') }}</p>
                                </div>
                                <x-status-badge :status="$session->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel title="Ratings received">
                @if ($ratings->isEmpty())
                    <x-empty-state icon="star">No ratings yet.</x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($ratings as $rating)
                            <li class="py-2.5">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm text-slate-700">From <span class="font-medium">{{ $rating->rater->name }}</span></p>
                                    <span>
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="{{ $i <= $rating->rating ? 'text-amber-500' : 'text-slate-200' }}">&#9733;</span>
                                        @endfor
                                    </span>
                                </div>
                                @if ($rating->comment)
                                    <p class="mt-1 text-sm text-slate-600">"{{ $rating->comment }}"</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="flex justify-end">
            <form method="POST" action="{{ route('admin.users.destroy', $student) }}"
                onsubmit="return confirm('Remove this student? Their skills, sessions and ratings will be deleted too.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                    <x-icon name="trash" class="h-4 w-4" /> Remove student
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
