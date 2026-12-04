@props(['user', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-11 w-11 text-base',
        'lg' => 'h-16 w-16 text-2xl',
    ];

    $palette = [
        'bg-maroon-100 text-maroon-700',
        'bg-gold-100 text-gold-700',
        'bg-sky-100 text-sky-700',
        'bg-emerald-100 text-emerald-700',
        'bg-amber-100 text-amber-700',
        'bg-rose-100 text-rose-700',
    ];

    $color = $palette[$user->id % count($palette)];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full font-semibold ' . $sizes[$size] . ' ' . $color]) }}>
    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
</span>