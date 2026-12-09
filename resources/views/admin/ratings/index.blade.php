@php
    $tabs = ['all' => 'All ratings', 'low' => '1-2 stars', 'comments' => 'With comments'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ratings &amp; Feedback</h1>
        <p class="mt-1 text-sm text-slate-500">Keep feedback fair and respectful. Remove offensive comments and follow up on low-rated mentors.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-maroon-200 border-t-4 border-t-amber-400 bg-white p-5 shadow-md">
                <p class="text-sm font-medium text-slate-500">Total ratings</p>
                <p class="mt-2 text-3xl font-bold text-maroon-900">{{ $totalRatings }}</p>
            </div>
            <div class="rounded-2xl border border-maroon-200 border-t-4 border-t-gold-400 bg-white p-5 shadow-md">
                <p class="text-sm font-medium text-slate-500">Average rating</p>
                <p class="mt-2 text-3xl font-bold text-maroon-900">
                    @if ($averageRating)
                        <span class="text-amber-500">&#9733;</span> {{ number_format($averageRating, 1) }}
                    @else
                        -
                    @endif
                </p>
            </div>
            <div class="rounded-2xl border border-maroon-200 border-t-4 border-t-rose-400 bg-white p-5 shadow-md">
                <p class="text-sm font-medium text-slate-500">Mentors needing follow-up</p>
                <p class="mt-2 text-3xl font-bold text-maroon-900">{{ $lowRated->count() }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- All ratings --}}
            <x-panel title="Recent ratings" class="lg:col-span-2">
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($tabs as $value => $label)
                        <a href="{{ route('admin.ratings.index', ['filter' => $value]) }}"
                            class="rounded-full px-3.5 py-1.5 text-sm font-medium transition {{ $filter === $value ? 'bg-maroon-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if ($ratings->isEmpty())
                    <x-empty-state icon="star">No ratings here yet.</x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($ratings as $rating)
                            @php
                                $skillName = $rating->groupSession?->skill?->name ?? $rating->session?->learningRequest?->skill?->name;
                            @endphp
                            <li class="py-4 first:pt-0">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="text-sm text-slate-700">
                                            <a href="{{ route('admin.users.show', $rating->rater) }}" class="font-semibold text-slate-900 hover:underline">{{ $rating->rater->name }}</a>
                                            rated
                                            <a href="{{ route('admin.users.show', $rating->ratee) }}" class="font-semibold text-slate-900 hover:underline">{{ $rating->ratee->name }}</a>
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $rating->group_session_id ? 'bg-maroon-600 text-white' : 'bg-slate-200 text-slate-700' }}">
                                                {{ $rating->group_session_id ? 'Group' : '1-on-1' }}
                                            </span>
                                            {{ $skillName }} &middot; {{ $rating->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                    <span class="text-lg leading-none">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <span class="{{ $i <= $rating->rating ? 'text-amber-500' : 'text-slate-200' }}">&#9733;</span>
                                        @endfor
                                    </span>
                                </div>

                                @if ($rating->comment)
                                    <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">"{{ $rating->comment }}"</p>
                                @endif

                                <div class="mt-2 flex flex-wrap gap-2">
                                    @if ($rating->comment)
                                        <form method="POST" action="{{ route('admin.ratings.remove-comment', $rating) }}"
                                            onsubmit="return confirm('Remove this comment? The stars will stay.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg px-2.5 py-1 text-xs font-medium text-amber-700 hover:bg-amber-50">Remove comment</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.ratings.destroy', $rating) }}"
                                        onsubmit="return confirm('Delete this whole rating?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Delete rating</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4">{{ $ratings->links() }}</div>
                @endif
            </x-panel>

            {{-- Low-rated mentors --}}
            <x-panel title="Needs follow-up" subtitle="Average below 2.5 after at least {{ \App\Models\User::MIN_RATINGS_TO_SHOW }} ratings.">
                @if ($lowRated->isEmpty())
                    <x-empty-state icon="check">No mentors need follow-up. Nice!</x-empty-state>
                @else
                    <ul class="space-y-3">
                        @foreach ($lowRated as $mentor)
                            <li class="flex items-center gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-3">
                                <x-avatar :user="$mentor" size="sm" />
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('admin.users.show', $mentor) }}" class="font-medium text-slate-900 hover:underline">{{ $mentor->name }}</a>
                                    <p class="text-xs text-slate-500">{{ $mentor->ratings_received_count }} ratings</p>
                                </div>
                                <span class="text-sm font-semibold text-rose-700">&#9733; {{ number_format($mentor->ratings_received_avg_rating, 1) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
