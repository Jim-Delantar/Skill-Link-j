<x-app-layout>
    <x-slot name="header">
        <a href="{{ $session ? route('group-sessions.show', $session) : route('students.show', $reportedUser) }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; Back
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
            {{ $session ? 'Report a session' : 'Report a student' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">Help keep SkillLink safe. Only admins will see your report and your name.</p>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-6">
        <div class="flex items-center gap-4 rounded-2xl border border-rose-100 bg-white p-5 shadow-md">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                <x-icon name="flag" class="h-6 w-6" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">You are reporting</p>
                @if ($session)
                    <p class="font-semibold text-slate-900">{{ $session->topic }}</p>
                    <p class="text-sm text-slate-500">Mentor: {{ $session->host->name }} &middot; {{ $session->scheduled_at->format('M j, Y g:i A') }}</p>
                @else
                    <p class="font-semibold text-slate-900">{{ $reportedUser->name }}</p>
                    <p class="text-sm text-slate-500">{{ $reportedUser->course ?? 'Student' }}</p>
                @endif
            </div>
        </div>

        <x-panel title="What happened?">
            <form method="POST" action="{{ route('reports.store', $session ? ['session' => $session->id] : ['user' => $reportedUser->id]) }}" class="space-y-5">
                @csrf

                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">Reason</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($reasons as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="reason" value="{{ $value }}" class="peer sr-only" @checked(old('reason') === $value)>
                                <span class="block rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:text-rose-800">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('reason') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label for="details" class="block text-sm font-medium text-slate-700">Details</label>
                    <textarea id="details" name="details" rows="5" maxlength="1000"
                        placeholder="Explain what happened, when, and anything that can help the admin check it."
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">{{ old('details') }}</textarea>
                    @error('details') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-rose-500">
                    <x-icon name="flag" class="h-4 w-4" /> Send report
                </button>
            </form>
        </x-panel>
    </div>
</x-app-layout>
