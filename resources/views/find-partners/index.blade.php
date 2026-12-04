<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Find Partners</h1>
        <p class="mt-1 text-sm text-slate-500">Discover students who can teach you, or who want to learn from you.</p>
    </x-slot>

    <div class="space-y-8">

        {{-- Search --}}
        <x-panel title="Search for someone who can teach">
            <form method="GET" action="{{ route('find-partners.index') }}"
                class="grid items-end gap-4 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="q" class="block text-sm font-medium text-slate-700">Skill name</label>
                    <div class="relative mt-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <x-icon name="search" class="h-4 w-4" />
                        </span>
                        <input id="q" type="text" name="q" value="{{ $search }}" placeholder="e.g. Python"
                            class="block w-full rounded-xl border-slate-300 pl-9 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    </div>
                </div>

                <div class="md:col-span-4">
                    <label for="category" class="block text-sm font-medium text-slate-700">Category</label>
                    <select id="category" name="category"
                        class="mt-1 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryId == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2 md:col-span-3">
                    <button type="submit"
                        class="inline-flex flex-1 items-center justify-center rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500 focus:outline-none focus:ring-2 focus:ring-maroon-500 focus:ring-offset-2">
                        Search
                    </button>
                    <a href="{{ route('find-partners.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Clear
                    </a>
                </div>
            </form>
        </x-panel>

        {{-- Search results (only after a search) --}}
        @if ($results !== null)
            <section>
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Search results</h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                        {{ $results->count() }} found
                    </span>
                </div>

                @if ($results->isEmpty())
                    <x-empty-state icon="search">No students found for that search.</x-empty-state>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($results as $student)
                            @include('find-partners.student', [
                                'student' => $student,
                                'teaches' => $student->userSkills,
                                'teachesLabel' => 'Can teach',
                            ])
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Suggested matches --}}
        <section>
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900">Suggested matches</h2>
                <p class="text-sm text-slate-500">
                    Based on the skills you can teach and the skills you want to learn. Two-way matches come first.
                </p>
            </div>

            @if ($matches->isEmpty())
                <x-empty-state icon="sparkles">
                    @if ($hasSkills)
                        No matches yet. Try adding more skills, or use the search above.
                    @else
                        Add the skills you can teach and want to learn to get matches.
                        <a href="{{ route('my-skills.index') }}" class="font-medium text-maroon-600 underline">Go to My Skills</a>
                    @endif
                </x-empty-state>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($matches as $match)
                        @include('find-partners.student', [
                            'student' => $match['student'],
                            'badge' => $match['badge'],
                            'teaches' => $match['they_teach'],
                            'teachesLabel' => 'Can teach you',
                            'wants' => $match['they_want'],
                            'wantsLabel' => 'Wants to learn from you',
                        ])
                    @endforeach
                </div>
            @endif
        </section>

    </div>
</x-app-layout>