<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('find-partners.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">
            &larr; Back to Find Partners
        </a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Student profile</h1>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        {{-- Profile card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-4">
                    <x-avatar :user="$student" size="lg" />
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-bold text-slate-900">{{ $student->name }}</h2>
                            <x-verified-badge :user="$student" />
                        </div>
                        <p class="text-sm text-slate-500">
                            {{ $student->course ?? 'No course listed' }}
                            @if ($student->year_level)
                                &middot; Year {{ $student->year_level }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-col items-end gap-2">
                    <x-rating-badge :count="(int) $student->ratings_received_count" :avg="$student->ratings_received_avg_rating" />
                    @if (auth()->id() !== $student->id)
                        <a href="{{ route('reports.create', ['user' => $student->id]) }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-400 hover:text-rose-600">
                            <x-icon name="flag" class="h-3.5 w-3.5" /> Report
                        </a>
                    @endif
                </div>
            </div>

            @if ($student->bio)
                <p class="mt-5 max-w-3xl text-slate-700">{{ $student->bio }}</p>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Left: skills and reviews --}}
            <div class="space-y-6 lg:col-span-2">
                <x-panel title="Can teach">
                    @if ($teachSkills->isEmpty())
                        <x-empty-state icon="sparkles">No teaching skills listed yet.</x-empty-state>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($teachSkills as $item)
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-medium text-slate-900">{{ $item->skill->name }}</p>
                                        <x-level-badge :level="$item->level" />
                                        @if ($pendingSkillIds->contains($item->skill_id))
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                                Request pending
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $item->skill->category->name }}</p>
                                    @if ($item->description)
                                        <p class="mt-1 text-sm text-slate-600">{{ $item->description }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                <x-panel title="Wants to learn">
                    @if ($learnSkills->isEmpty())
                        <x-empty-state icon="sparkles">No learning goals listed yet.</x-empty-state>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($learnSkills as $item)
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-medium text-slate-900">{{ $item->skill->name }}</p>
                                        <x-level-badge :level="$item->level" />
                                    </div>
                                    <p class="mt-0.5 text-sm text-slate-500">{{ $item->skill->category->name }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                @if ($approvedCredentials->isNotEmpty())
                    <x-panel title="Verified proof of skill" subtitle="Checked and approved by a SkillLink admin.">
                        <ul class="space-y-3">
                            @foreach ($approvedCredentials as $credential)
                                <li class="flex items-start gap-3 rounded-xl border border-emerald-100 bg-emerald-50/50 p-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                                        <x-icon name="badge-check" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">{{ $credential->title }}</p>
                                        <p class="text-xs text-slate-500">{{ $credential->skill->name }} &middot; {{ $credential->typeLabel() }}</p>
                                        @if ($credential->description)
                                            <p class="mt-1 text-sm text-slate-600">{{ $credential->description }}</p>
                                        @endif
                                        <div class="mt-1 flex gap-3 text-sm">
                                            @if ($credential->link)
                                                <a href="{{ $credential->link }}" target="_blank" rel="noopener noreferrer" class="text-maroon-600 hover:underline">Open link</a>
                                            @endif
                                            @if ($credential->file_path)
                                                <a href="{{ route('credentials.file', $credential) }}" target="_blank" class="text-maroon-600 hover:underline">View file</a>
                                            @endif
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-panel>
                @endif

                @if ($reviews->isNotEmpty())
                    <x-panel title="Recent reviews">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($reviews as $review)
                                <li class="flex gap-3 py-4 first:pt-0 last:pb-0">
                                    <x-avatar :user="$review->rater" size="sm" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-medium text-slate-900">{{ $review->rater->name }}</p>
                                            <span class="text-sm" aria-label="{{ $review->rating }} out of 5">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <span class="{{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200' }}">&#9733;</span>
                                                @endfor
                                            </span>
                                        </div>
                                        @if ($review->comment)
                                            <p class="mt-1 text-sm text-slate-600">{{ $review->comment }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </x-panel>
                @endif
            </div>

            {{-- Right: send a request --}}
            @if ($canRequest)
                <div class="lg:col-span-1">
                    <x-panel title="Send a learning request" subtitle="Ask {{ $student->name }} to teach you." class="lg:sticky lg:top-24">
                        @if ($requestableSkills->isEmpty())
                            <x-empty-state icon="inbox">
                                @if ($teachSkills->isEmpty())
                                    This student has not listed any skills to teach yet.
                                @else
                                    You already have a pending request for each skill this student teaches.
                                @endif
                            </x-empty-state>
                        @else
                            <form method="POST" action="{{ route('requests.store', $student) }}" class="space-y-4">
                                @csrf

                                <div>
                                    <label for="skill_id" class="block text-sm font-medium text-slate-700">
                                        Which skill do you want to learn?
                                    </label>
                                    <select id="skill_id" name="skill_id"
                                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                                        <option value="">Choose a skill</option>
                                        @foreach ($requestableSkills as $item)
                                            <option value="{{ $item->skill_id }}" @selected(old('skill_id') == $item->skill_id)>
                                                {{ $item->skill->name }} ({{ ucfirst($item->level) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('skill_id')
                                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="message" class="block text-sm font-medium text-slate-700">
                                        Message <span class="font-normal text-slate-400">(optional)</span>
                                    </label>
                                    <textarea id="message" name="message" rows="4" maxlength="500"
                                        class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500"
                                        placeholder="Say hi and tell them what you want to learn.">{{ old('message') }}</textarea>
                                    @error('message')
                                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                                    Send request
                                    <x-icon name="arrow-right" class="h-4 w-4" />
                                </button>
                            </form>
                        @endif
                    </x-panel>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>