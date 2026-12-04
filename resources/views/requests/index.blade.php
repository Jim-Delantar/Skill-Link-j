<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Requests</h1>
        <p class="mt-1 text-sm text-slate-500">Answer requests from other students and follow the ones you sent.</p>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <x-flash />

        {{-- Requests I received --}}
        <x-panel title="Requests to teach me" subtitle="Students who asked you to teach them a skill.">
            <x-slot name="action">
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $received->count() }}</span>
            </x-slot>

            @if ($received->isEmpty())
                <x-empty-state icon="inbox">Nobody has sent you a request yet.</x-empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($received as $item)
                        <li class="py-5 first:pt-0 last:pb-0">
                            <div class="flex items-start gap-4">
                                <x-avatar :user="$item->learner" size="md" />

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <p class="text-sm text-slate-600">
                                            <a href="{{ route('students.show', $item->learner) }}"
                                                class="font-semibold text-slate-900 hover:text-maroon-600">{{ $item->learner->name }}</a>
                                            wants to learn
                                            <span class="font-semibold text-slate-900">{{ $item->skill->name }}</span>
                                        </p>
                                        <x-status-badge :status="$item->status" />
                                    </div>

                                    <p class="mt-0.5 text-xs text-slate-400">{{ $item->created_at->diffForHumans() }}</p>

                                    @if ($item->message)
                                        <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm italic text-slate-600">
                                            "{{ $item->message }}"
                                        </p>
                                    @endif

                                    @if ($item->status === 'pending')
                                        <div class="mt-3 flex gap-2">
                                            <form method="POST" action="{{ route('requests.respond', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="accepted">
                                                <button type="submit"
                                                    class="rounded-xl bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500">
                                                    Accept
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('requests.respond', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="declined">
                                                <button type="submit"
                                                    class="rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50">
                                                    Decline
                                                </button>
                                            </form>
                                        </div>
                                    @endif

                                    @include('requests._session', ['item' => $item])
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        {{-- Requests I sent --}}
        <x-panel title="Requests I sent" subtitle="Skills you asked other students to teach you.">
            <x-slot name="action">
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $sent->count() }}</span>
            </x-slot>

            @if ($sent->isEmpty())
                <x-empty-state icon="inbox">
                    You haven't sent any requests.
                    <a href="{{ route('find-partners.index') }}" class="font-medium text-maroon-600 underline">Find partners</a>
                </x-empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($sent as $item)
                        <li class="py-5 first:pt-0 last:pb-0">
                            <div class="flex items-start gap-4">
                                <x-avatar :user="$item->teacher" size="md" />

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <p class="text-sm text-slate-600">
                                            <span class="font-semibold text-slate-900">{{ $item->skill->name }}</span>
                                            with
                                            <a href="{{ route('students.show', $item->teacher) }}"
                                                class="font-semibold text-slate-900 hover:text-maroon-600">{{ $item->teacher->name }}</a>
                                        </p>
                                        <x-status-badge :status="$item->status" />
                                    </div>

                                    <p class="mt-0.5 text-xs text-slate-400">{{ $item->created_at->diffForHumans() }}</p>

                                    @if ($item->message)
                                        <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-sm italic text-slate-600">
                                            "{{ $item->message }}"
                                        </p>
                                    @endif

                                    @if ($item->status === 'pending')
                                        <form method="POST" action="{{ route('requests.cancel', $item) }}" class="mt-3"
                                            onsubmit="return confirm('Cancel this request?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                                Cancel request
                                            </button>
                                        </form>
                                    @endif

                                    @include('requests._session', ['item' => $item])
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-app-layout>