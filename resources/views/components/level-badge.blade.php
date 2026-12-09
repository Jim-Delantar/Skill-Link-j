{{--
    One color per expertise level, used everywhere in SkillLink:
    Beginner = blue, Intermediate = gold, Advanced = maroon, All levels = gray.
    Usage: <x-level-badge level="beginner" />
--}}
@props(['level'])

@php
    $styles = [
        'beginner' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'intermediate' => 'bg-gold-50 text-gold-700 ring-gold-600/30',
        'advanced' => 'bg-maroon-50 text-maroon-700 ring-maroon-600/20',
        'all' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];

    $labels = ['all' => 'All levels'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset ' . ($styles[$level] ?? $styles['all'])]) }}>
    {{ $labels[$level] ?? ucfirst($level) }}
</span>
