@php
    $badgeStyles = [
        'Two-way match' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'Can teach you' => 'bg-maroon-50 text-maroon-700 ring-maroon-600/20',
        'Wants to learn from you' => 'bg-gold-50 text-gold-700 ring-gold-600/20',
    ];
@endphp

<article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <x-avatar :user="$student" size="md" />
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 font-semibold text-slate-900">
                    <span class="truncate">{{ $student->name }}</span>
                    <x-verified-badge :user="$student" :label="false" />
                </p>
                <p class="truncate text-sm text-slate-500">
                    {{ $student->course ?? 'No course listed' }}
                    @if ($student->year_level)
                        &middot; Year {{ $student->year_level }}
                    @endif
                </p>
            </div>
        </div>

        <x-rating-badge :count="(int) $student->ratings_received_count" :avg="$student->ratings_received_avg_rating" />
    </div>

    @if (! empty($badge))
        <div class="mt-3">
            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $badgeStyles[$badge] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
                {{ $badge }}
            </span>
        </div>
    @endif

    @if ($student->bio)
        <p class="mt-3 line-clamp-2 text-sm text-slate-600">{{ $student->bio }}</p>
    @endif

    @if ($teaches->isNotEmpty())
        <div class="mt-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $teachesLabel }}</p>
            <div class="mt-1.5 flex flex-wrap gap-2">
                @foreach ($teaches as $item)
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-sm text-slate-800">
                        {{ $item->skill->name }}
                        <x-level-badge :level="$item->level" />
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @if (isset($wants) && $wants->isNotEmpty())
        <div class="mt-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $wantsLabel }}</p>
            <div class="mt-1.5 flex flex-wrap gap-2">
                @foreach ($wants as $item)
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-sm text-slate-800">
                        {{ $item->skill->name }}
                        <x-level-badge :level="$item->level" />
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-auto pt-5">
        <a href="{{ route('students.show', $student) }}"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-maroon-300 hover:bg-maroon-50 hover:text-maroon-700">
            View profile
            <x-icon name="arrow-right" class="h-4 w-4" />
        </a>
    </div>
</article>