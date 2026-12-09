@props(['title' => null, 'subtitle' => null])

{{--
    Card with a maroon header bar. The [&_...] classes recolor links and badges
    placed in the header's "action" slot so they stay readable on maroon.
--}}
<section {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-maroon-200 bg-white shadow-md transition hover:shadow-lg']) }}>
    @if ($title)
        <header class="flex items-start justify-between gap-4 border-b-2 border-gold-400 bg-gradient-to-r from-maroon-700 to-maroon-800 px-5 py-3.5
            [&_a.text-maroon-600]:text-gold-300 [&_a.text-maroon-600:hover]:text-gold-200">
            <div>
                <h3 class="text-base font-semibold text-white">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-maroon-100">{{ $subtitle }}</p>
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
