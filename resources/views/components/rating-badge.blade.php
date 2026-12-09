@props(['count' => 0, 'avg' => null])

{{-- Shows the star average once a student has enough ratings; otherwise a quiet note. --}}
@if ($count >= \App\Models\User::MIN_RATINGS_TO_SHOW && $avg !== null)
    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20">
        <span>&#9733;</span>
        {{ number_format($avg, 1) }}
        <span class="font-normal text-amber-600/80">({{ $count }})</span>
    </span>
@else
    <span class="text-xs text-slate-400" title="Ratings show after {{ \App\Models\User::MIN_RATINGS_TO_SHOW }} completed sessions">
        No ratings yet
    </span>
@endif
