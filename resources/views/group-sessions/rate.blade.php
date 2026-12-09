<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('groups.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; Back to study groups
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Rate your mentor</h1>
    </x-slot>

    <div class="mx-auto max-w-2xl space-y-6">

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Completed group session</p>
            <p class="mt-1 text-lg font-semibold text-slate-900">{{ $groupSession->topic }}</p>
            <p class="text-sm text-slate-500">
                {{ $groupSession->skill->name }} &middot; {{ $groupSession->levelLabel() }}
                &middot; {{ $groupSession->participants_count }} participants
                &middot; {{ $groupSession->scheduled_at->format('D, M j, Y \a\t g:i A') }}
            </p>

            <div class="mt-4 flex items-center gap-3">
                <x-avatar :user="$groupSession->host" size="md" />
                <div>
                    <p class="text-xs text-slate-400">You are rating the mentor</p>
                    <p class="text-sm font-medium text-slate-900">{{ $groupSession->host->name }}</p>
                </div>
            </div>
        </div>

        <x-panel>
            <form method="POST" action="{{ route('group-sessions.rate.store', $groupSession) }}" class="space-y-6">
                @csrf

                <div>
                    <p class="text-sm font-medium text-slate-700">
                        How was {{ $groupSession->host->name }} as a mentor? (knowledge, clarity, and handling the group)
                    </p>

                    <div class="mt-3 flex flex-row-reverse justify-end gap-1">
                        @foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Very poor'] as $value => $label)
                            <input type="radio" id="star{{ $value }}" name="rating" value="{{ $value }}"
                                class="peer sr-only" required @checked(old('rating') == $value)>
                            <label for="star{{ $value }}" title="{{ $label }}"
                                class="cursor-pointer text-4xl leading-none text-slate-300 transition hover:text-amber-400 peer-checked:text-amber-400 [&:hover~label]:text-amber-400">
                                &#9733;
                            </label>
                        @endforeach
                    </div>

                    <p class="mt-2 text-xs text-slate-400">1 star = very poor, 5 stars = excellent.</p>

                    @error('rating')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="comment" class="block text-sm font-medium text-slate-700">
                        Comment <span class="font-normal text-slate-400">(optional)</span>
                    </label>
                    <textarea id="comment" name="comment" rows="4" maxlength="500"
                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500"
                        placeholder="Be kind and specific. What went well, and what could be better?">{{ old('comment') }}</textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Your comment will appear on {{ $groupSession->host->name }}'s profile, together with your name.
                    </p>
                    @error('comment')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit"
                        class="inline-flex items-center rounded-xl bg-maroon-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                        Submit rating
                    </button>
                    <a href="{{ route('groups.index') }}"
                        class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Back
                    </a>
                </div>
            </form>
        </x-panel>
    </div>
</x-app-layout>
