@php
    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'rejected' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
    ];
    $statusLabels = ['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Not approved'];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">My Credentials</h1>
        <p class="mt-1 text-sm text-slate-500">
            Show proof of the skills you teach. Once an admin approves it, you get a Verified badge that students can trust.
        </p>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-2">
            <x-flash />

            <x-panel title="Submit proof" subtitle="A certificate, a project, your grades, or experience.">
                @if ($teachSkills->isEmpty())
                    <x-empty-state icon="sparkles">
                        You need a skill you can teach first.
                        <a href="{{ route('my-skills.index') }}" class="font-medium text-maroon-600 hover:underline">Add one in My Skills</a>.
                    </x-empty-state>
                @else
                    <form method="POST" action="{{ route('credentials.store') }}" enctype="multipart/form-data" class="space-y-5">
                        @csrf

                        <div>
                            <label for="skill_id" class="block text-sm font-medium text-slate-700">Skill this proves</label>
                            <select id="skill_id" name="skill_id"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                                @foreach ($teachSkills as $entry)
                                    <option value="{{ $entry->skill_id }}" @selected(old('skill_id') == $entry->skill_id)>
                                        {{ $entry->skill->name }} ({{ ucfirst($entry->level) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('skill_id')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="type" class="block text-sm font-medium text-slate-700">Type of proof</label>
                            <select id="type" name="type"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="title" class="block text-sm font-medium text-slate-700">Title</label>
                            <input id="title" type="text" name="title" maxlength="150" value="{{ old('title') }}"
                                placeholder="e.g. Python Essentials 1 (Cisco NetAcad)"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('title')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="link" class="block text-sm font-medium text-slate-700">Link</label>
                            <input id="link" type="url" name="link" maxlength="255" value="{{ old('link') }}"
                                placeholder="https://github.com/yourname/project"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('link')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="file" class="block text-sm font-medium text-slate-700">
                                or upload a file <span class="font-normal text-slate-400">(JPG, PNG or PDF, up to 4 MB)</span>
                            </label>
                            <input id="file" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                class="mt-2 block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:rounded-l-xl file:border-0 file:bg-maroon-600 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-white hover:file:bg-maroon-500">
                            <p class="mt-1 text-xs text-slate-500">Only you and admins can see the file until it is approved.</p>
                            @error('file')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="description" class="block text-sm font-medium text-slate-700">
                                Short explanation <span class="font-normal text-slate-400">(optional)</span>
                            </label>
                            <textarea id="description" name="description" rows="3" maxlength="1000"
                                placeholder="What does this show? e.g. 1.0 grade in Programming 1, or a system I built."
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">{{ old('description') }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-maroon-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            <x-icon name="badge-check" class="h-4 w-4" />
                            Submit for review
                        </button>
                    </form>
                @endif
            </x-panel>
        </div>

        <div class="lg:col-span-3">
            <x-panel title="What I submitted" subtitle="Approved proof shows on your profile with a Verified badge.">
                <x-slot name="action">
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $credentials->count() }}</span>
                </x-slot>

                @if ($credentials->isEmpty())
                    <x-empty-state icon="badge-check">You have not submitted any proof yet.</x-empty-state>
                @else
                    <ul class="space-y-4">
                        @foreach ($credentials as $credential)
                            <li class="rounded-xl border border-slate-200 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-900">{{ $credential->title }}</p>
                                        <p class="text-sm text-slate-500">
                                            {{ $credential->skill->name }} &middot; {{ $credential->typeLabel() }}
                                            &middot; sent {{ $credential->created_at->diffForHumans() }}
                                        </p>
                                    </div>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $statusStyles[$credential->status] }}">
                                        {{ $statusLabels[$credential->status] }}
                                    </span>
                                </div>

                                @if ($credential->description)
                                    <p class="mt-2 text-sm text-slate-600">{{ $credential->description }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                                    @if ($credential->link)
                                        <a href="{{ $credential->link }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 text-maroon-600 hover:underline">
                                            <x-icon name="link" class="h-4 w-4" /> Open link
                                        </a>
                                    @endif
                                    @if ($credential->file_path)
                                        <a href="{{ route('credentials.file', $credential) }}" target="_blank"
                                            class="inline-flex items-center gap-1.5 text-maroon-600 hover:underline">
                                            <x-icon name="document" class="h-4 w-4" /> View file
                                        </a>
                                    @endif

                                    <form method="POST" action="{{ route('credentials.destroy', $credential) }}" class="ml-auto"
                                        onsubmit="return confirm('Remove this credential?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-sm font-medium text-rose-600 hover:bg-rose-50">
                                            <x-icon name="trash" class="h-4 w-4" /> Remove
                                        </button>
                                    </form>
                                </div>

                                @if ($credential->status === 'rejected' && $credential->admin_note)
                                    <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">
                                        <span class="font-semibold">Admin note:</span> {{ $credential->admin_note }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>
</x-app-layout>
