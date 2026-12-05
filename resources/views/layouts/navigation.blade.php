@php
    if (Auth::user()->isAdmin()) {
        // Admin menu
        $links = [
            ['route' => 'admin.dashboard', 'label' => 'Overview', 'icon' => 'shield-check', 'match' => ['admin.dashboard']],
            ['route' => 'admin.users.index', 'label' => 'Students', 'icon' => 'users', 'match' => ['admin.users.*']],
            ['route' => 'admin.skills.index', 'label' => 'Skills', 'icon' => 'sparkles', 'match' => ['admin.skills.*', 'admin.categories.*']],
        ];
    } else {
        // Student menu
        $links = [
            ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'match' => ['dashboard']],
            ['route' => 'my-skills.index', 'label' => 'My Skills', 'icon' => 'sparkles', 'match' => ['my-skills.*']],
            ['route' => 'find-partners.index', 'label' => 'Find Partners', 'icon' => 'search', 'match' => ['find-partners.*', 'students.*']],
            ['route' => 'requests.index', 'label' => 'Requests', 'icon' => 'inbox', 'match' => ['requests.*']],
            ['route' => 'sessions.index', 'label' => 'Sessions', 'icon' => 'calendar', 'match' => ['sessions.*', 'ratings.*']],
        ];
    }
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b-2 border-gold-400 bg-white/90 backdrop-blur">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}">
                    <x-brand />
                </a>

                <div class="hidden items-center gap-1 md:flex">
                    @foreach ($links as $link)
                        @php $active = request()->routeIs(...$link['match']); @endphp
                        <a href="{{ route($link['route']) }}"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition {{ $active ? 'bg-maroon-50 text-maroon-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                            <x-icon :name="$link['icon']" class="h-4 w-4" />
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="hidden md:flex md:items-center">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white py-1 pl-1 pr-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                            <x-avatar :user="Auth::user()" size="sm" />
                            <span>{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profile
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                                Log Out
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="flex items-center md:hidden">
                <button @click="open = ! open" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" aria-label="Toggle menu">
                    <x-icon name="menu" x-show="! open" class="h-6 w-6" />
                    <x-icon name="x" x-show="open" x-cloak class="h-6 w-6" />
                </button>
            </div>
        </div>
    </div>

    <div x-show="open" x-cloak class="border-t border-slate-200 md:hidden">
        <div class="space-y-1 px-4 py-3">
            @foreach ($links as $link)
                @php $active = request()->routeIs(...$link['match']); @endphp
                <a href="{{ route($link['route']) }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-maroon-50 text-maroon-700' : 'text-slate-600 hover:bg-slate-100' }}">
                    <x-icon :name="$link['icon']" class="h-4 w-4" />
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>

        <div class="border-t border-slate-100 px-4 py-3">
            <div class="flex items-center gap-3 px-3">
                <x-avatar :user="Auth::user()" size="md" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}"
                    class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                    Profile
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 hover:bg-rose-50">
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>