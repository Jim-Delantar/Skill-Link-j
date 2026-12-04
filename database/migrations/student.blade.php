<div class="border rounded-lg p-4">
    <div class="flex justify-between items-start gap-4">
        <div>
            <p class="font-semibold">{{ $student->name }}</p>
            <p class="text-sm text-gray-500">
                {{ $student->course ?? 'No course listed' }}
                @if ($student->year_level)
                    &middot; Year {{ $student->year_level }}
                @endif
            </p>
        </div>

        <div class="text-right text-sm">
            @if (! empty($badge))
                <span class="inline-block px-2 py-1 bg-green-100 text-green-800 rounded text-xs mb-1">
                    {{ $badge }}
                </span><br>
            @endif

            @if ($student->ratings_received_count >= \App\Models\User::MIN_RATINGS_TO_SHOW)
                <span class="text-yellow-600">
                    &#9733; {{ number_format($student->ratings_received_avg_rating, 1) }}
                </span>
                <span class="text-gray-500">({{ $student->ratings_received_count }})</span>
            @else
                <span class="text-gray-500">New</span>
            @endif
        </div>
    </div>

    @if ($student->bio)
        <p class="text-sm text-gray-600 mt-2">{{ $student->bio }}</p>
    @endif

    @if ($teaches->isNotEmpty())
        <div class="mt-3">
            <p class="text-xs font-semibold text-gray-500 uppercase">{{ $teachesLabel }}</p>
            <div class="flex flex-wrap gap-2 mt-1">
                @foreach ($teaches as $item)
                    <span class="px-2 py-1 bg-blue-50 text-blue-800 rounded text-sm">
                        {{ $item->skill->name }} ({{ ucfirst($item->level) }})
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    @if (isset($wants) && $wants->isNotEmpty())
        <div class="mt-3">
            <p class="text-xs font-semibold text-gray-500 uppercase">{{ $wantsLabel }}</p>
            <div class="flex flex-wrap gap-2 mt-1">
                @foreach ($wants as $item)
                    <span class="px-2 py-1 bg-purple-50 text-purple-800 rounded text-sm">
                        {{ $item->skill->name }} ({{ ucfirst($item->level) }})
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>