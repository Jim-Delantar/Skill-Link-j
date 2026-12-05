@php
    $stats = [
        ['label' => 'Students', 'value' => $studentCount, 'icon' => 'users', 'tone' => 'bg-maroon-50 text-maroon-600', 'note' => 'Registered accounts', 'href' => route('admin.users.index'), 'link' => 'Manage students'],
        ['label' => 'Skills offered', 'value' => $skillCount, 'icon' => 'sparkles', 'tone' => 'bg-gold-50 text-gold-600', 'note' => $categoryCount . ' categories', 'href' => route('admin.skills.index'), 'link' => 'Manage skills'],
        ['label' => 'Learning requests', 'value' => $requestCount, 'icon' => 'inbox', 'tone' => 'bg-amber-50 text-amber-600', 'note' => $pendingCount . ' pending', 'href' => null, 'link' => null],
        ['label' => 'Sessions', 'value' => $sessionCount, 'icon' => 'calendar', 'tone' => 'bg-sky-50 text-sky-600', 'note' => $completedCount . ' completed, ' . $ratingCount . ' ratings', 'href' => null, 'link' => null],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Admin Panel</h1>
            <span class="rounded-full bg-maroon-600 px-2.5 py-1 text-xs font-semibold text-white">Admin</span>
        </div>
        <p class="mt-1 text-sm text-slate-500">Overview of everything happening on SkillLink.</p>
    </x-slot>

    <div class="space-y-8">
        <x-flash />

        {{-- Stats --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-3 text-3xl font-bold text-slate-900">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $stat['note'] }}</p>
                    @if ($stat['href'])
                        <a href="{{ $stat['href'] }}" class="mt-1 inline-block text-sm font-medium text-maroon-600 hover:underline">
                            {{ $stat['link'] }}
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Recent requests --}}
            <x-panel title="Recent requests" subtitle="The latest learning requests between students." class="lg:col-span-3">
                @if ($recentRequests->isEmpty())
                    <x-empty-state icon="inbox">No requests have been sent yet.</x-empty-state>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($recentRequests as $req)
                            <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-900">{{ $req->skill->name }}</p>
                                    <p class="truncate text-sm text-slate-500">
                                        {{ $req->learner->name }} asked {{ $req->teacher->name }}
                                        &middot; {{ $req->created_at->diffForHumans() }}
                                    </p>
                                </div>
                                <x-status-badge :status="$req->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <div class="space-y-6 lg:col-span-2">
                {{-- Newest students --}}
                <x-panel title="Newest students">
                    <x-slot name="action">
                        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">View all</a>
                    </x-slot>

                    @if ($recentStudents->isEmpty())
                        <x-empty-state icon="users">No students yet.</x-empty-state>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($recentStudents as $student)
                                <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                    <x-avatar :user="$student" size="sm" />
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $student->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $student->course ?: 'No course set' }} &middot; joined {{ $student->created_at->diffForHumans() }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

                {{-- Popular skills --}}
                <x-panel title="Popular skills" subtitle="Most listed by students.">
                    @if ($popularSkills->isEmpty())
                        <x-empty-state icon="sparkles">No skills have been added by students yet.</x-empty-state>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($popularSkills as $skill)
                                <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $skill->name }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $skill->category->name }}</p>
                                    </div>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $skill->user_skills_count }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>
