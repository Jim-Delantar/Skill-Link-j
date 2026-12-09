@php
    $tabs = ['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All'];
    $statusStyles = [
        'open' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        'resolved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'dismissed' => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Reports</h1>
        <p class="mt-1 text-sm text-slate-500">Problems students reported about sessions or other students.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="flex flex-wrap gap-2">
            @foreach ($tabs as $value => $label)
                @php $count = $value === 'all' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
                <a href="{{ route('admin.reports.index', ['status' => $value]) }}"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition {{ $status === $value ? 'bg-maroon-700 text-white shadow' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $status === $value ? 'bg-gold-400 text-maroon-900' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
                </a>
            @endforeach
        </div>

        @if ($reports->isEmpty())
            <x-panel>
                <x-empty-state icon="flag">{{ $status === 'open' ? 'No open reports. All clear!' : 'No reports here.' }}</x-empty-state>
            </x-panel>
        @else
            <div class="space-y-4">
                @foreach ($reports as $report)
                    <x-panel>
                        <div class="flex flex-col gap-5 lg:flex-row">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusStyles[$report->status] }}">{{ ucfirst($report->status) }}</span>
                                    <span class="rounded-full bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white">{{ $report->reasonLabel() }}</span>
                                    <span class="text-xs text-slate-500">{{ $report->created_at->diffForHumans() }}</span>
                                </div>

                                <p class="mt-3 text-sm text-slate-700">
                                    <a href="{{ route('admin.users.show', $report->reporter) }}" class="font-semibold text-slate-900 hover:underline">{{ $report->reporter->name }}</a>
                                    reported
                                    @if ($report->groupSession)
                                        the session <span class="font-semibold text-slate-900">"{{ $report->groupSession->topic }}"</span>
                                        ({{ $report->groupSession->skill->name }}, {{ $report->groupSession->scheduled_at->format('M j, Y') }})
                                        by
                                    @endif
                                    @if ($report->reportedUser)
                                        <a href="{{ route('admin.users.show', $report->reportedUser) }}" class="font-semibold text-slate-900 hover:underline">{{ $report->reportedUser->name }}</a>
                                    @endif
                                </p>

                                @if ($report->details)
                                    <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">"{{ $report->details }}"</p>
                                @endif

                                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                    @if ($report->groupSession)
                                        <a href="{{ route('admin.group-sessions.index', ['q' => $report->groupSession->topic]) }}" class="font-medium text-maroon-600 hover:underline">Find this session</a>
                                    @endif
                                    @if ($report->reportedUser)
                                        <a href="{{ route('admin.users.show', $report->reportedUser) }}" class="font-medium text-maroon-600 hover:underline">View reported student</a>
                                    @endif
                                </div>

                                @if ($report->handled_at)
                                    <p class="mt-3 text-xs text-slate-500">
                                        {{ ucfirst($report->status) }} by {{ $report->handler?->name ?? 'an admin' }} {{ $report->handled_at->diffForHumans() }}.
                                        @if ($report->admin_note) Note: {{ $report->admin_note }} @endif
                                    </p>
                                @endif
                            </div>

                            @if ($report->status === 'open')
                                <div class="w-full shrink-0 lg:w-72">
                                    <form method="POST" action="{{ route('admin.reports.handle', $report) }}" class="space-y-3 rounded-xl bg-maroon-50/60 p-4 ring-1 ring-maroon-100">
                                        @csrf
                                        @method('PATCH')
                                        <p class="text-sm font-semibold text-maroon-900">Your decision</p>
                                        <textarea name="admin_note" rows="2" maxlength="500" placeholder="What did you do? (optional)"
                                            class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500"></textarea>
                                        <div class="grid grid-cols-2 gap-2">
                                            <button type="submit" name="decision" value="resolved"
                                                class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">Resolved</button>
                                            <button type="submit" name="decision" value="dismissed"
                                                class="rounded-lg bg-white px-3 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50">Dismiss</button>
                                        </div>
                                        <p class="text-[11px] text-slate-500">Resolved = you took action (e.g. cancelled the session). Dismiss = no problem found.</p>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </x-panel>
                @endforeach
            </div>

            <div>{{ $reports->links() }}</div>
        @endif
    </div>
</x-app-layout>
