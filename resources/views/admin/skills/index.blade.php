<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Skills &amp; Categories</h1>
        <p class="mt-1 text-sm text-slate-500">Control which skills students can pick from.</p>
    </x-slot>

    <div class="space-y-6">
        <x-flash />

        <div class="grid gap-6 lg:grid-cols-5">

            {{-- Forms --}}
            <div class="space-y-6 lg:col-span-2 lg:self-start">
                <x-panel title="Add a category" subtitle="For example: Cooking, Sports.">
                    <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="category_name" class="block text-sm font-medium text-slate-700">Category name</label>
                            <input id="category_name" type="text" name="category_name" value="{{ old('category_name') }}" maxlength="100"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('category_name')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add category
                        </button>
                    </form>
                </x-panel>

                <x-panel title="Add a skill" subtitle="Put it inside an existing category.">
                    <form method="POST" action="{{ route('admin.skills.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-slate-700">Category</label>
                            <select id="category_id" name="category_id"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                                <option value="">Choose a category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="skill_name" class="block text-sm font-medium text-slate-700">Skill name</label>
                            <input id="skill_name" type="text" name="skill_name" value="{{ old('skill_name') }}" maxlength="100"
                                class="mt-2 block w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-maroon-500 focus:ring-maroon-500">
                            @error('skill_name')
                                <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-maroon-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                            <x-icon name="plus" class="h-4 w-4" />
                            Add skill
                        </button>
                    </form>
                </x-panel>
            </div>

            {{-- Existing categories --}}
            <div class="space-y-6 lg:col-span-3">
                @forelse ($categories as $category)
                    <x-panel :title="$category->name" :subtitle="$category->skills->count() . ' ' . \Illuminate\Support\Str::plural('skill', $category->skills->count())">
                        <x-slot name="action">
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                onsubmit="return confirm('Delete this category?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                    Delete category
                                </button>
                            </form>
                        </x-slot>

                        @if ($category->skills->isEmpty())
                            <x-empty-state icon="sparkles">No skills in this category yet.</x-empty-state>
                        @else
                            <ul class="divide-y divide-slate-100">
                                @foreach ($category->skills as $skill)
                                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-900">{{ $skill->name }}</p>
                                            <p class="text-xs text-slate-500">Used by {{ $skill->user_skills_count }} {{ \Illuminate\Support\Str::plural('listing', $skill->user_skills_count) }}</p>
                                        </div>
                                        <form method="POST" action="{{ route('admin.skills.destroy', $skill) }}"
                                            onsubmit="return confirm('Delete this skill?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                                Delete
                                            </button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </x-panel>
                @empty
                    <x-empty-state icon="sparkles">No categories yet. Add your first one.</x-empty-state>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
