@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($title)
        <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-slate-500">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($action)
                <div class="shrink-0">{{ $action }}</div>
            @endisset
        </header>
    @endif

    <div class="p-6">
        {{ $slot }}
    </div>
</section>