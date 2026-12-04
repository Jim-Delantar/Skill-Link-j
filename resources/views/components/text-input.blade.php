@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500']) }}>