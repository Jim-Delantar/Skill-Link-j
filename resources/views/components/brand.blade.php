@props(['size' => 'md', 'dark' => false])

@php
    $box = $size === 'lg' ? 'h-12 w-12 rounded-2xl' : 'h-9 w-9 rounded-xl';
    $icon = $size === 'lg' ? 'h-8 w-8' : 'h-6 w-6';
    $text = $size === 'lg' ? 'text-2xl' : 'text-lg';
@endphp

<span class="inline-flex items-center gap-2.5">
    <span class="{{ $box }} inline-flex items-center justify-center bg-gradient-to-br from-maroon-600 to-maroon-800 shadow-sm ring-1 ring-gold-400/70">
        <svg viewBox="0 0 24 24" fill="none" stroke="#FFC72C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="{{ $icon }}" aria-hidden="true">
            <path d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" />
        </svg>
    </span>
    <span class="{{ $text }} font-bold tracking-tight {{ $dark ? 'text-white' : 'text-maroon-900' }}">Skill<span class="{{ $dark ? 'text-gold-300' : 'text-gold-600' }}">Link</span></span>
</span>