<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Students</h1>
        <p class="mt-1 text-sm text-slate-500">See every student account and remove accounts that break the rules.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <x-panel>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search by name, email or course"
                        class="block w-full rounded-xl border-slate-300 pl-9 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                </div>
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                    Search
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Clear
                    </a>
                @endif
            </form>
        </x-panel>

        <x-panel :title="$students->total() . ' ' . \Illuminate\Support\Str::plural('student', $students->total())">
            @if ($students->isEmpty())
                <x-empty-state icon="users">No students found.</x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="pb-3 pr-4 font-semibold">Student</th>
                                <th class="pb-3 pr-4 font-semibold">Course</th>
                                <th class="pb-3 pr-4 font-semibold">Teach / Learn</th>
                                <th class="pb-3 pr-4 font-semibold">Ratings</th>
                                <th class="pb-3 pr-4 font-semibold">Joined</th>
                                <th class="pb-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($students as $student)
                                <tr>
                                    <td class="py-3 pr-4">
                                        <div class="flex items-center gap-3">
                                            <x-avatar :user="$student" size="sm" />
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.users.show', $student) }}" class="inline-flex items-center gap-1.5 font-medium text-slate-900 hover:text-maroon-600 hover:underline">
                                                    {{ $student->name }}
                                                    <x-verified-badge :user="$student" :label="false" />
                                                </a>
                                                <p class="text-xs text-slate-500">{{ $student->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                        {{ $student->course ?: '-' }}@if ($student->year_level), Year {{ $student->year_level }}@endif
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                        {{ $student->teaching_skills_count }} / {{ $student->learning_skills_count }}
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">{{ $student->ratings_received_count }}</td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">{{ $student->created_at->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap py-3 text-right">
                                        <a href="{{ route('admin.users.show', $student) }}" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-maroon-600 transition hover:bg-maroon-50">View</a>
                                        <form method="POST" action="{{ route('admin.users.destroy', $student) }}" class="inline"
                                            onsubmit="return confirm('Remove this student? Their skills, requests, sessions and ratings will be deleted too.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                                Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $students->links() }}
                </div>
            @endif
        </x-panel>
    </div>
</x-app-layout>
