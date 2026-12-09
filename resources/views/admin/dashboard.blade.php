@php
    $stats = [
        ['label' => 'Students', 'value' => $studentCount, 'icon' => 'users', 'tone' => 'bg-maroon-100 text-maroon-700', 'edge' => 'border-t-maroon-600',
            'note' => $categoryCount . ' study groups, ' . $skillCount . ' skills', 'href' => route('admin.users.index'), 'link' => 'Manage students'],
        ['label' => 'Group sessions', 'value' => $groupSessionCount, 'icon' => 'calendar', 'tone' => 'bg-sky-100 text-sky-700', 'edge' => 'border-t-sky-400',
            'note' => $groupThisWeekCount . ' this week, ' . $groupCompletedCount . ' completed', 'href' => route('admin.group-sessions.index'), 'link' => 'View sessions'],
        ['label' => 'Verified mentors', 'value' => $verifiedMentorCount, 'icon' => 'badge-check', 'tone' => 'bg-emerald-100 text-emerald-700', 'edge' => 'border-t-emerald-500',
            'note' => $pendingCredentialCount . ' waiting for review', 'href' => route('admin.credentials.index'), 'link' => 'Review credentials'],
        ['label' => 'Average rating', 'value' => $averageRating ? number_format($averageRating, 1) : '-', 'icon' => 'star', 'tone' => 'bg-amber-100 text-amber-700', 'edge' => 'border-t-amber-400',
            'note' => $ratingCount . ' ratings in total', 'href' => route('admin.ratings.index'), 'link' => 'Review ratings'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Admin Panel</h1>
            <span class="rounded-full bg-gold-400 px-2.5 py-1 text-xs font-bold text-maroon-900">Admin</span>
        </div>
        <p class="mt-1 text-sm text-slate-500">Monitor study groups, verify mentors, and keep feedback fair.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        {{-- Needs attention --}}
        @if ($openReportCount > 0)
            <a href="{{ route('admin.reports.index') }}"
                class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-rose-600 to-rose-500 px-5 py-4 text-white shadow-md transition hover:shadow-lg">
                <span class="flex items-center gap-3">
                    <x-icon name="flag" class="h-6 w-6" />
                    <span class="font-semibold">{{ $openReportCount }} open {{ \Illuminate\Support\Str::plural('report', $openReportCount) }} from students</span>
                </span>
                <span class="inline-flex items-center gap-1 text-sm font-bold">Review now <x-icon name="arrow-right" class="h-4 w-4" /></span>
            </a>
        @endif

        @if ($pendingCredentialCount > 0)
            <a href="{{ route('admin.credentials.index') }}"
                class="flex items-center justify-between gap-4 rounded-2xl bg-gradient-to-r from-gold-400 to-gold-300 px-5 py-4 text-maroon-900 shadow-md transition hover:shadow-lg">
                <span class="flex items-center gap-3">
                    <x-icon name="badge-check" class="h-6 w-6" />
                    <span class="font-semibold">{{ $pendingCredentialCount }} mentor {{ \Illuminate\Support\Str::plural('credential', $pendingCredentialCount) }} waiting for your review</span>
                </span>
                <span class="inline-flex items-center gap-1 text-sm font-bold">Review now <x-icon name="arrow-right" class="h-4 w-4" /></span>
            </a>
        @endif

        {{-- Stats --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="rounded-2xl border border-maroon-200 border-t-4 {{ $stat['edge'] }} bg-white p-5 shadow-md transition hover:-translate-y-0.5 hover:shadow-lg">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $stat['tone'] }}">
                            <x-icon :name="$stat['icon']" class="h-5 w-5" />
                        </span>
                    </div>
                    <p class="mt-2 text-3xl font-bold text-maroon-900">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ $stat['note'] }}</p>
                    <a href="{{ $stat['href'] }}" class="mt-1 inline-block text-sm font-medium text-maroon-600 hover:underline">{{ $stat['link'] }}</a>
                </div>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Groups at a glance --}}
            <x-panel title="Groups at a glance" subtitle="Members per expertise level. Groups with no mentors need recruiting." class="lg:col-span-3">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="pb-3 pr-4 font-semibold">Group</th>
                                <th class="pb-3 pr-3 text-center font-semibold">Members</th>
                                <th class="pb-3 pr-3 text-center font-semibold">Mentors</th>
                                <th class="pb-3 font-semibold">By level</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($groups as $group)
                                @php $total = max(1, $group['beginner'] + $group['intermediate'] + $group['advanced']); @endphp
                                <tr>
                                    <td class="py-3 pr-4 font-medium text-slate-900">{{ $group['category']->name }}</td>
                                    <td class="py-3 pr-3 text-center text-slate-700">{{ $group['members'] }}</td>
                                    <td class="py-3 pr-3 text-center">
                                        @if ($group['mentors'] === 0)
                                            <span class="rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700">0</span>
                                        @else
                                            <span class="text-slate-700">{{ $group['mentors'] }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        @if ($group['members'] === 0)
                                            <span class="text-xs text-slate-400">No members yet</span>
                                        @else
                                            {{-- A bar split into Advanced / Intermediate / Beginner --}}
                                            <div class="flex h-2.5 w-full min-w-[120px] overflow-hidden rounded-full bg-slate-100"
                                                title="Advanced {{ $group['advanced'] }}, Intermediate {{ $group['intermediate'] }}, Beginner {{ $group['beginner'] }}">
                                                <span class="bg-maroon-600" style="width: {{ $group['advanced'] / $total * 100 }}%"></span>
                                                <span class="bg-gold-400" style="width: {{ $group['intermediate'] / $total * 100 }}%"></span>
                                                <span class="bg-sky-400" style="width: {{ $group['beginner'] / $total * 100 }}%"></span>
                                            </div>
                                            <p class="mt-1 text-[11px] text-slate-500">A {{ $group['advanced'] }} &middot; I {{ $group['intermediate'] }} &middot; B {{ $group['beginner'] }}</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-maroon-600"></span> Advanced</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-gold-400"></span> Intermediate</span>
                    <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-sky-400"></span> Beginner</span>
                </div>
            </x-panel>

            <div class="space-y-6 lg:col-span-2">
                {{-- Pending credentials --}}
                <x-panel title="Waiting for review">
                    <x-slot name="action">
                        <a href="{{ route('admin.credentials.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">View all</a>
                    </x-slot>
                    @if ($pendingCredentials->isEmpty())
                        <x-empty-state icon="badge-check">No credentials to review.</x-empty-state>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($pendingCredentials as $credential)
                                <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                    <x-avatar :user="$credential->user" size="sm" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium text-slate-900">{{ $credential->title }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $credential->user->name }} &middot; {{ $credential->skill->name }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>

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
                                        <a href="{{ route('admin.users.show', $student) }}" class="block truncate text-sm font-medium text-slate-900 hover:underline">{{ $student->name }}</a>
                                        <p class="truncate text-xs text-slate-500">{{ $student->course ?: 'No course set' }} &middot; joined {{ $student->created_at->diffForHumans() }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-panel>
            </div>
        </div>

        {{-- Recent group sessions --}}
        <x-panel title="Recent group sessions" subtitle="The newest sessions created by mentors.">
            <x-slot name="action">
                <a href="{{ route('admin.group-sessions.index') }}" class="text-sm font-medium text-maroon-600 hover:underline">Manage</a>
            </x-slot>
            @if ($recentGroupSessions->isEmpty())
                <x-empty-state icon="calendar">No group sessions yet.</x-empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentGroupSessions as $session)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ $session->topic }}</p>
                                <p class="text-sm text-slate-500">
                                    {{ $session->skill->category->name }} &middot; {{ $session->skill->name }}
                                    &middot; mentor {{ $session->host->name }}
                                    &middot; {{ $session->participants_count }}/{{ $session->max_participants }} joined
                                    &middot; {{ $session->scheduled_at->format('M j, g:i A') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-level-badge :level="$session->level" />
                                <x-status-badge :status="$session->status" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                One-on-one: {{ $requestCount }} requests ({{ $pendingCount }} pending), {{ $sessionCount }} sessions.
            </p>
        </x-panel>
    </div>
</x-app-layout>
