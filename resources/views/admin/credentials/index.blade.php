@php
    $tabs = ['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Mentor Credentials</h1>
        <p class="mt-1 text-sm text-slate-500">Check the proof mentors send. Approving it gives them a Verified badge.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="flex flex-wrap gap-2">
            @foreach ($tabs as $value => $label)
                @php $count = $value === 'all' ? $counts->sum() : ($counts[$value] ?? 0); @endphp
                <a href="{{ route('admin.credentials.index', ['status' => $value]) }}"
                    class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition {{ $status === $value ? 'bg-maroon-700 text-white shadow' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $status === $value ? 'bg-gold-400 text-maroon-900' : 'bg-slate-100 text-slate-600' }}">{{ $count }}</span>
                </a>
            @endforeach
        </div>

        @if ($credentials->isEmpty())
            <x-panel>
                <x-empty-state icon="badge-check">
                    {{ $status === 'pending' ? 'Nothing to review right now.' : 'No credentials here.' }}
                </x-empty-state>
            </x-panel>
        @else
            <div class="space-y-4">
                @foreach ($credentials as $credential)
                    <x-panel>
                        <div class="flex flex-col gap-5 lg:flex-row">
                            {{-- What was submitted --}}
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusStyles[$credential->status] }}">
                                        {{ ucfirst($credential->status) }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $credential->typeLabel() }} &middot; sent {{ $credential->created_at->diffForHumans() }}</span>
                                </div>

                                <p class="mt-2 text-lg font-semibold text-slate-900">{{ $credential->title }}</p>

                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                    <x-avatar :user="$credential->user" size="sm" />
                                    <a href="{{ route('admin.users.show', $credential->user) }}" class="font-medium text-maroon-600 hover:underline">{{ $credential->user->name }}</a>
                                    <span>for</span>
                                    <span class="font-medium text-slate-800">{{ $credential->skill->name }}</span>
                                    <span class="text-slate-400">({{ $credential->skill->category->name }})</span>
                                </div>

                                @if ($credential->description)
                                    <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $credential->description }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                    @if ($credential->link)
                                        <a href="{{ $credential->link }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-maroon-700 hover:bg-maroon-50">
                                            <x-icon name="link" class="h-4 w-4" />
                                            <span class="max-w-xs truncate">{{ $credential->link }}</span>
                                        </a>
                                    @endif
                                    @if ($credential->file_path)
                                        <a href="{{ route('credentials.file', $credential) }}" target="_blank"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-maroon-700 hover:bg-maroon-50">
                                            <x-icon name="document" class="h-4 w-4" /> Open uploaded file
                                        </a>
                                    @endif
                                </div>

                                @if ($credential->file_path && $credential->isImage())
                                    <a href="{{ route('credentials.file', $credential) }}" target="_blank" class="mt-3 block w-fit">
                                        <img src="{{ route('credentials.file', $credential) }}" alt="Uploaded proof"
                                            class="max-h-48 rounded-lg border border-slate-200 object-contain">
                                    </a>
                                @endif

                                @if ($credential->reviewed_at)
                                    <p class="mt-3 text-xs text-slate-500">
                                        Reviewed by {{ $credential->reviewer?->name ?? 'an admin' }} {{ $credential->reviewed_at->diffForHumans() }}.
                                        @if ($credential->admin_note)
                                            Note: {{ $credential->admin_note }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            {{-- Decision --}}
                            <div class="w-full shrink-0 lg:w-72">
                                <form method="POST" action="{{ route('admin.credentials.review', $credential) }}" class="space-y-3 rounded-xl bg-maroon-50/60 p-4 ring-1 ring-maroon-100">
                                    @csrf
                                    @method('PATCH')
                                    <p class="text-sm font-semibold text-maroon-900">
                                        {{ $credential->status === 'pending' ? 'Your decision' : 'Change decision' }}
                                    </p>
                                    <textarea name="admin_note" rows="2" maxlength="500"
                                        placeholder="Reason (needed when rejecting)"
                                        class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">{{ $credential->status === 'rejected' ? $credential->admin_note : '' }}</textarea>
                                    @if ($errors->has('admin_note') && old('_credential') == $credential->id)
                                        <p class="text-sm text-rose-600">{{ $errors->first('admin_note') }}</p>
                                    @endif
                                    <input type="hidden" name="_credential" value="{{ $credential->id }}">
                                    <div class="grid grid-cols-2 gap-2">
                                        <button type="submit" name="decision" value="approved"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500">
                                            <x-icon name="check" class="h-4 w-4" /> Approve
                                        </button>
                                        <button type="submit" name="decision" value="rejected"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-rose-600 ring-1 ring-rose-200 hover:bg-rose-50">
                                            <x-icon name="x" class="h-4 w-4" /> Reject
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </x-panel>
                @endforeach
            </div>

            <div>{{ $credentials->links() }}</div>
        @endif
    </div>
</x-app-layout>
