@php
    $lists = [
        [
            'title' => 'Skills I can teach',
            'subtitle' => 'What other students can learn from you.',
            'items' => $teachSkills,
            'empty' => "You haven't added any teaching skills yet.",
        ],
        [
            'title' => 'Skills I want to learn',
            'subtitle' => 'What you would like a partner to teach you.',
            'items' => $learnSkills,
            'empty' => "You haven't added any learning goals yet.",
        ],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Skills</h1>
                <p class="mt-1 text-sm text-slate-500">Tell others what you can teach and what you want to learn.</p>
            </div>
            <a href="{{ route('credentials.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-gold-400 px-4 py-2.5 text-sm font-bold text-maroon-900 shadow-sm transition hover:bg-gold-300">
                <x-icon name="badge-check" class="h-4 w-4" />
                Get verified as a mentor
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Add skill form --}}
            <x-panel title="Add a skill" subtitle="Choose from the list below." class="lg:col-span-2 lg:self-start">
                <form method="POST" action="{{ route('my-skills.store') }}" class="space-y-5">
                    @csrf

                    <fieldset>
                        <legend class="text-sm font-medium text-slate-700">This is a skill I...</legend>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach (['teach' => 'Can teach', 'learn' => 'Want to learn'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="{{ $value }}" class="peer sr-only"
                                        @checked(old('type', 'teach') === $value)>
                                    <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50 peer-checked:border-maroon-600 peer-checked:bg-maroon-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-maroon-500">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('type')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label for="skill_id" class="block text-sm font-medium text-slate-700">Skill</label>
                        <select id="skill_id" name="skill_id"
                            class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            <option value="">Choose a skill</option>
                            @foreach ($categories as $category)
                                <optgroup label="{{ $category->name }}">
                                    @foreach ($category->skills as $skill)
                                        <option value="{{ $skill->id }}" @selected(old('skill_id') == $skill->id)>
                                            {{ $skill->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('skill_id')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium text-slate-700">My level</legend>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            @foreach (['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'] as $value => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="level" value="{{ $value }}" class="peer sr-only"
                                        @checked(old('level', 'beginner') === $value)>
                                    <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50 peer-checked:border-maroon-600 peer-checked:bg-maroon-50 peer-checked:text-maroon-700 peer-focus-visible:ring-2 peer-focus-visible:ring-maroon-500">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('level')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label for="description" class="block text-sm font-medium text-slate-700">
                            Notes <span class="font-normal text-slate-400">(optional)</span>
                        </label>
                        <textarea id="description" name="description" rows="3" maxlength="500"
                            class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500"
                            placeholder="What can you teach, or what do you want to learn about it?">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add skill
                    </button>
                </form>
            </x-panel>

            {{-- Two lists --}}
            <div class="space-y-6 lg:col-span-3">
                @foreach ($lists as $list)
                    <x-panel :title="$list['title']" :subtitle="$list['subtitle']">
                        <x-slot name="action">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                {{ $list['items']->count() }}
                            </span>
                        </x-slot>

                        @if ($list['items']->isEmpty())
                            <x-empty-state icon="sparkles">{{ $list['empty'] }}</x-empty-state>
                        @else
                            <ul class="divide-y divide-slate-100">
                                @foreach ($list['items'] as $item)
                                    <li class="flex items-start justify-between gap-4 py-4 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-medium text-slate-900">{{ $item->skill->name }}</p>
                                                <x-level-badge :level="$item->level" />
                                            </div>
                                            <p class="mt-0.5 text-sm text-slate-500">{{ $item->skill->category->name }}</p>
                                            @if ($item->description)
                                                <p class="mt-1 text-sm text-slate-600">{{ $item->description }}</p>
                                            @endif
                                        </div>

                                        <form method="POST" action="{{ route('my-skills.destroy', $item) }}"
                                            onsubmit="return confirm('Remove this skill?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                                Remove
                                            </button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-panel>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>