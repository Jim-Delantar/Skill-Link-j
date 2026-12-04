<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('requests.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; Back to requests
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Schedule a session</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-6">

        {{-- Who is learning what --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Accepted request</p>
            <p class="mt-1 text-lg font-semibold text-slate-900">{{ $learningRequest->skill->name }}</p>

            <div class="mt-4 flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-3">
                    <x-avatar :user="$learningRequest->teacher" size="md" />
                    <div>
                        <p class="text-xs text-slate-400">Teacher</p>
                        <p class="text-sm font-medium text-slate-900">{{ $learningRequest->teacher->name }}</p>
                    </div>
                </div>

                <x-icon name="arrow-right" class="h-5 w-5 text-slate-300" />

                <div class="flex items-center gap-3">
                    <x-avatar :user="$learningRequest->learner" size="md" />
                    <div>
                        <p class="text-xs text-slate-400">Learner</p>
                        <p class="text-sm font-medium text-slate-900">{{ $learningRequest->learner->name }}</p>
                    </div>
                </div>
            </div>
        </div>

        <x-panel title="Session details" subtitle="Pick a time that works for both of you.">
            <form method="POST" action="{{ route('sessions.store', $learningRequest) }}" class="space-y-5">
                @csrf

                <div>
                    <label for="topic" class="block text-sm font-medium text-slate-700">Topic</label>
                    <input id="topic" type="text" name="topic" maxlength="255"
                        value="{{ old('topic', $learningRequest->skill->name) }}"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('topic')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="scheduled_at" class="block text-sm font-medium text-slate-700">Date and time</label>
                    <input id="scheduled_at" type="datetime-local" name="scheduled_at"
                        min="{{ now()->format('Y-m-d\TH:i') }}"
                        value="{{ old('scheduled_at') }}"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('scheduled_at')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">Mode</legend>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        @foreach (['online' => ['label' => 'Online', 'icon' => 'video'], 'in_person' => ['label' => 'In person', 'icon' => 'map-pin']] as $value => $option)
                            <label class="cursor-pointer">
                                <input type="radio" name="mode" value="{{ $value }}" class="peer sr-only"
                                    @checked(old('mode', 'online') === $value)>
                                <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 peer-checked:border-maroon-600 peer-checked:bg-maroon-50 peer-checked:text-maroon-700 peer-focus-visible:ring-2 peer-focus-visible:ring-maroon-500">
                                    <x-icon :name="$option['icon']" class="h-5 w-5" />
                                    {{ $option['label'] }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('mode')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="location_or_link" class="block text-sm font-medium text-slate-700">
                        Meeting link (online) or place (in person)
                    </label>
                    <input id="location_or_link" type="text" name="location_or_link" maxlength="255"
                        value="{{ old('location_or_link') }}"
                        placeholder="e.g. https://meet.google.com/abc-defg-hij or Library, 2nd floor"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('location_or_link')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                        <x-icon name="calendar" class="h-4 w-4" />
                        Schedule session
                    </button>
                    <a href="{{ route('requests.index') }}"
                        class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Back
                    </a>
                </div>
            </form>
        </x-panel>
    </div>
</x-app-layout>