@if (session('status'))
    <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <x-icon name="check" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
        <p>{{ session('status') }}</p>
    </div>
@endif

@if ($errors->has('status'))
    <div class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <x-icon name="x" class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" />
        <p>{{ $errors->first('status') }}</p>
    </div>
@endif