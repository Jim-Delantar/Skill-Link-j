@props(['icon' => 'sparkles'])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center">
    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <div class="mt-3 text-sm text-slate-500">{{ $slot }}</div>
</div>