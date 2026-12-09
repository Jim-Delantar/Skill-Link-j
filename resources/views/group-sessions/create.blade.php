<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('groups.show', $category) }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; Back to {{ $category->name }} Group
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Host a group session</h1>
        <p class="mt-1 text-sm text-slate-500">You will be the mentor. Students from the {{ $category->name }} Group can join.</p>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-6">
        @unless (auth()->user()->isVerifiedMentor())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                <p class="flex items-center gap-2">
                    <x-icon name="badge-check" class="h-5 w-5 text-emerald-600" />
                    Tip: verified mentors get more students. Upload a certificate or project as proof.
                </p>
                <a href="{{ route('credentials.index') }}" class="font-semibold text-emerald-800 hover:underline">Get verified</a>
            </div>
        @endunless

        <x-panel title="Session details" subtitle="Pick the skill, who it is for, and when it happens.">
            <form method="POST" action="{{ route('group-sessions.store', $category) }}" class="space-y-5">
                @csrf

                <div>
                    <label for="skill_id" class="block text-sm font-medium text-slate-700">Skill you will teach</label>
                    <select id="skill_id" name="skill_id"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                        @foreach ($teachSkills as $entry)
                            <option value="{{ $entry->skill_id }}" @selected(old('skill_id') == $entry->skill_id)>
                                {{ $entry->skill->name }} (your level: {{ ucfirst($entry->level) }})
                            </option>
                        @endforeach
                    </select>
                    @error('skill_id')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="topic" class="block text-sm font-medium text-slate-700">Topic</label>
                    <input id="topic" type="text" name="topic" maxlength="255" value="{{ old('topic') }}"
                        placeholder="e.g. Python loops and lists"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    @error('topic')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">
                        What will you cover? <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <textarea id="description" name="description" rows="3" maxlength="1000"
                        placeholder="What to bring, what to install, what you will do together."
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">Who is it for?</legend>
                    <p class="text-xs text-slate-500">Only students at this level for the skill can join. You can only pick up to your own level.</p>
                    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($levels as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="level" value="{{ $value }}" class="peer sr-only" @checked(old('level', 'beginner') === $value)>
                                <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 peer-checked:border-maroon-600 peer-checked:bg-maroon-50 peer-checked:text-maroon-700">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('level')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="scheduled_at" class="block text-sm font-medium text-slate-700">Date and time</label>
                        <input id="scheduled_at" type="datetime-local" name="scheduled_at"
                            min="{{ now()->format('Y-m-d\TH:i') }}" value="{{ old('scheduled_at') }}"
                            class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                        @error('scheduled_at')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_participants" class="block text-sm font-medium text-slate-700">Maximum students</label>
                        <input id="max_participants" type="number" name="max_participants" min="2" max="50"
                            value="{{ old('max_participants', 10) }}"
                            class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                        @error('max_participants')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-slate-700">Mode</legend>
                    <div class="mt-2 grid grid-cols-2 gap-3">
                        @foreach (['online' => ['label' => 'Online', 'icon' => 'video'], 'in_person' => ['label' => 'In person', 'icon' => 'map-pin']] as $value => $option)
                            <label class="cursor-pointer">
                                <input type="radio" name="mode" value="{{ $value }}" class="peer sr-only" @checked(old('mode', 'online') === $value)>
                                <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50 peer-checked:border-maroon-600 peer-checked:bg-maroon-50 peer-checked:text-maroon-700">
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
                        placeholder="e.g. https://meet.google.com/abc-defg-hij or Computer Lab 2"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    <p class="mt-1 text-xs text-slate-500">Only students who join can see this.</p>
                    @error('location_or_link')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3 pt-2">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                        <x-icon name="calendar" class="h-4 w-4" />
                        Create group session
                    </button>
                    <a href="{{ route('groups.show', $category) }}"
                        class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Back
                    </a>
                </div>
            </form>
        </x-panel>
    </div>
</x-app-layout>
