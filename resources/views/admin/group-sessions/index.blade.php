@php
    $tabs = ['all' => 'All', 'scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Group Sessions</h1>
        <p class="mt-1 text-sm text-slate-500">Every group session on SkillLink. Cancel ones that are fake, spam, or break the rules.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        {{-- Filters --}}
        <x-panel>
            <form method="GET" action="{{ route('admin.group-sessions.index') }}" class="grid gap-3 md:grid-cols-[1fr_220px_auto]">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search topic or mentor"
                        class="block w-full rounded-xl border-slate-300 pl-9 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                </div>
                <select name="group" class="block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                    <option value="0">All groups</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }} Group</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-maroon-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-maroon-500">Filter</button>
            </form>

            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($tabs as $value => $label)
                    @php $count = $value === 'all' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
                    <a href="{{ route('admin.group-sessions.index', ['status' => $value, 'group' => $categoryId ?: null, 'q' => $search ?: null]) }}"
                        class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium transition {{ $status === $value ? 'bg-maroon-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $label }}
                        <span class="rounded-full px-1.5 text-xs font-semibold {{ $status === $value ? 'bg-gold-400 text-maroon-900' : 'bg-white text-slate-600' }}">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        </x-panel>

        <x-panel :title="$sessions->total() . ' ' . \Illuminate\Support\Str::plural('session', $sessions->total())">
            @if ($sessions->isEmpty())
                <x-empty-state icon="calendar">No group sessions match these filters.</x-empty-state>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="pb-3 pr-4 font-semibold">Session</th>
                                <th class="pb-3 pr-4 font-semibold">Mentor</th>
                                <th class="pb-3 pr-4 font-semibold">When</th>
                                <th class="pb-3 pr-4 font-semibold">Joined</th>
                                <th class="pb-3 pr-4 font-semibold">Rating</th>
                                <th class="pb-3 pr-4 font-semibold">Status</th>
                                <th class="pb-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($sessions as $session)
                                <tr class="align-top">
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-slate-900">{{ $session->topic }}</p>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                            {{ $session->skill->category->name }} &middot; {{ $session->skill->name }}
                                            <x-level-badge :level="$session->level" />
                                        </div>
                                        {{-- Who joined, opened with a click --}}
                                        @if ($session->participants_count > 0)
                                            <details class="mt-2 text-xs">
                                                <summary class="cursor-pointer font-medium text-maroon-600">See who joined</summary>
                                                <ul class="mt-1.5 space-y-1 text-slate-600">
                                                    @foreach ($session->participants as $participant)
                                                        <li>
                                                            <a href="{{ route('admin.users.show', $participant) }}" class="hover:underline">{{ $participant->name }}</a>
                                                            <span class="text-slate-400">{{ $participant->email }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4">
                                        <a href="{{ route('admin.users.show', $session->host) }}" class="inline-flex items-center gap-1.5 font-medium text-slate-800 hover:text-maroon-600 hover:underline">
                                            {{ $session->host->name }}
                                            <x-verified-badge :user="$session->host" :label="false" />
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                        {{ $session->scheduled_at->format('M j, Y') }}<br>
                                        <span class="text-xs text-slate-400">{{ $session->scheduled_at->format('g:i A') }} &middot; {{ $session->mode === 'online' ? 'Online' : 'In person' }}</span>
                                    </td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">{{ $session->participants_count }} / {{ $session->max_participants }}</td>
                                    <td class="whitespace-nowrap py-3 pr-4 text-slate-600">
                                        @if ($session->ratings_avg_rating)
                                            <span class="text-amber-600">&#9733;</span> {{ number_format($session->ratings_avg_rating, 1) }}
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-4"><x-status-badge :status="$session->status" /></td>
                                    <td class="py-3 text-right">
                                        @if ($session->status === 'scheduled')
                                            <form method="POST" action="{{ route('admin.group-sessions.cancel', $session) }}"
                                                onsubmit="return confirm('Cancel this session for everyone who joined?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">Cancel</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">{{ $sessions->links() }}</div>
            @endif
        </x-panel>
    </div>
</x-app-layout>
