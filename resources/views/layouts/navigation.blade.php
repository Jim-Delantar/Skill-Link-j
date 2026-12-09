@php
    if (Auth::user()->isAdmin()) {
        // Admin menu
        $links = [
            ['route' => 'admin.dashboard', 'label' => 'Overview', 'icon' => 'shield-check', 'match' => ['admin.dashboard']],
            ['route' => 'admin.users.index', 'label' => 'Students', 'icon' => 'users', 'match' => ['admin.users.*']],
            ['route' => 'admin.skills.index', 'label' => 'Skills', 'icon' => 'sparkles', 'match' => ['admin.skills.*', 'admin.categories.*']],
            ['route' => 'admin.group-sessions.index', 'label' => 'Sessions', 'icon' => 'calendar', 'match' => ['admin.group-sessions.*']],
            ['route' => 'admin.credentials.index', 'label' => 'Credentials', 'icon' => 'badge-check', 'match' => ['admin.credentials.*']],
            ['route' => 'admin.ratings.index', 'label' => 'Ratings', 'icon' => 'star', 'match' => ['admin.ratings.*']],
            ['route' => 'admin.reports.index', 'label' => 'Reports', 'icon' => 'flag', 'match' => ['admin.reports.*']],
        ];
    } else {
        // Student menu
        $links = [
            ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'match' => ['dashboard']],
            ['route' => 'my-skills.index', 'label' => 'My Skills', 'icon' => 'sparkles', 'match' => ['my-skills.*']],
            ['route' => 'groups.index', 'label' => 'Study Groups', 'icon' => 'users', 'match' => ['groups.*', 'group-sessions.*']],
            ['route' => 'find-partners.index', 'label' => 'Find Partners', 'icon' => 'search', 'match' => ['find-partners.*', 'students.*']],
            ['route' => 'requests.index', 'label' => 'Requests', 'icon' => 'inbox', 'match' => ['requests.*']],
            ['route' => 'sessions.index', 'label' => 'Sessions', 'icon' => 'calendar', 'match' => ['sessions.*', 'ratings.*']],
        ];
    }
@endphp

<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b-4 border-gold-400 bg-maroon-700 shadow-md">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                    <x-brand :dark="true" />
                    @if (Auth::user()->isAdmin())
                        <span class="rounded-md bg-gold-400 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-maroon-900">Admin</span>
                    @endif
                </a>

                <div class="hidden items-center gap-1 md:flex">
                    @foreach ($links as $link)
                        @php $active = request()->routeIs(...$link['match']); @endphp
                        <a href="{{ route($link['route']) }}"
                            class="inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition {{ $active ? 'bg-white/15 text-white ring-1 ring-white/20' : 'text-maroon-100 hover:bg-white/10 hover:text-white' }}">
                            <x-icon :name="$link['icon']" class="h-4 w-4" />
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="hidden md:flex md:items-center md:gap-3">
                <x-notification-bell />
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 py-1 pl-1 pr-3 text-sm font-medium text-white transition hover:bg-white/20">
                            <x-avatar :user="Auth::user()" size="sm" />
                            {{-- Admins have more menu items, so their name only shows on wide screens. --}}
                            <span class="whitespace-nowrap {{ Auth::user()->isAdmin() ? 'hidden 2xl:inline' : '' }}">{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4 text-maroon-200" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profile
                        </x-dropdown-link>

                        @unless (Auth::user()->isAdmin())
                            <x-dropdown-link :href="route('credentials.index')">
                                My Credentials
                            </x-dropdown-link>
                        @endunless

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

            <div class="flex items-center gap-2 md:hidden">
                <x-notification-bell />
                <button @click="open = ! open" class="rounded-lg p-2 text-maroon-100 hover:bg-white/10" aria-label="Toggle menu">
                    <x-icon name="menu" x-show="! open" class="h-6 w-6" />
                    <x-icon name="x" x-show="open" x-cloak class="h-6 w-6" />
                </button>
            </div>
        </div>
    </div>

    <div x-show="open" x-cloak class="border-t border-white/10 bg-maroon-800 md:hidden">
        <div class="space-y-1 px-4 py-3">
            @foreach ($links as $link)
                @php $active = request()->routeIs(...$link['match']); @endphp
                <a href="{{ route($link['route']) }}"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-white/15 text-white' : 'text-maroon-100 hover:bg-white/10' }}">
                    <x-icon :name="$link['icon']" class="h-4 w-4" />
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>

        <div class="border-t border-white/10 px-4 py-3">
            <div class="flex items-center gap-3 px-3">
                <x-avatar :user="Auth::user()" size="md" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-white">{{ Auth::user()->name }}</p>
                    <p class="truncate text-xs text-maroon-200">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}"
                    class="block rounded-lg px-3 py-2 text-sm font-medium text-maroon-100 hover:bg-white/10">
                    Profile
                </a>

                @unless (Auth::user()->isAdmin())
                    <a href="{{ route('credentials.index') }}"
                        class="block rounded-lg px-3 py-2 text-sm font-medium text-maroon-100 hover:bg-white/10">
                        My Credentials
                    </a>
                @endunless

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-gold-300 hover:bg-white/10">
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
