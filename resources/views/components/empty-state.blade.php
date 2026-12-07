@props(['icon' => 'sparkles'])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-maroon-200 bg-maroon-50/60 px-6 py-6 text-center">
    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-maroon-400 ring-1 ring-maroon-100">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <div class="mt-3 text-sm text-slate-600">{{ $slot }}</div>
</div>
