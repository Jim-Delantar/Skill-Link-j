<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Find Partners
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Search form --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">Search for someone who can teach</h3>

                <form method="GET" action="{{ route('find-partners.index') }}"
                    class="grid md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label for="q" class="block text-sm font-medium text-gray-700">Skill name</label>
                        <input id="q" type="text" name="q" value="{{ $search }}"
                            placeholder="e.g. Python"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    </div>

                    <div>
                        <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
                        <select id="category" name="category"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($categoryId == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex gap-2">
                        <button type="submit"
                            class="px-4 py-2 bg-gray-800 text-white rounded-md hover:bg-gray-700">
                            Search
                        </button>
                        <a href="{{ route('find-partners.index') }}"
                            class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            Clear
                        </a>
                    </div>
                </form>
            </div>

            {{-- Search results (only shown after a search) --}}
            @if ($results !== null)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">Search results</h3>

                    <div class="space-y-4">
                        @forelse ($results as $student)
                            @include('find-partners.student', [
                                'student' => $student,
                                'teaches' => $student->userSkills,
                                'teachesLabel' => 'Can teach',
                            ])
                        @empty
                            <p class="text-sm text-gray-500">No students found for that search.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            {{-- Suggested matches --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-1">Suggested matches</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Based on the skills you can teach and the skills you want to learn. Two-way matches come first.
                </p>

                <div class="space-y-4">
                    @forelse ($matches as $match)
                        @include('find-partners.student', [
                            'student' => $match['student'],
                            'badge' => $match['badge'],
                            'teaches' => $match['they_teach'],
                            'teachesLabel' => 'Can teach you',
                            'wants' => $match['they_want'],
                            'wantsLabel' => 'Wants to learn from you',
                        ])
                    @empty
                        @if ($hasSkills)
                            <p class="text-sm text-gray-500">
                                No matches yet. Try adding more skills, or use the search above.
                            </p>
                        @else
                            <p class="text-sm text-gray-500">
                                Add the skills you can teach and want to learn to get matches.
                                <a href="{{ route('my-skills.index') }}" class="text-blue-600 underline">Go to My Skills</a>
                            </p>
                        @endif
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>