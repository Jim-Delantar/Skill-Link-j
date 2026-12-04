@props(['status'])

@php
    $styles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'accepted' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'declined' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        'scheduled' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    ];
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $styles[$status] ?? 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">
    {{ ucfirst($status) }}
</span>