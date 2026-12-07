@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-maroon-100 bg-white shadow-sm transition hover:shadow-md']) }}>
    @if ($title)
        <header class="flex items-start justify-between gap-4 rounded-t-2xl border-b border-slate-100 bg-maroon-100/60 px-5 py-3.5">
            <div>
                <h3 class="text-base font-semibold text-maroon-900">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($action)
                <div class="shrink-0">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="p-5">
        {{ $slot }}
    </div>
</section>