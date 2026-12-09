{{--
    Bell icon in the top bar. Shows how many notifications are unread,
    and the latest five when clicked.
--}}
@php
    $me = Auth::user();
    $unreadCount = $me->unreadNotifications()->count();
    $latest = $me->notifications()->take(5)->get();
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false">
    <button type="button" @click="open = ! open"
        class="relative flex h-10 w-10 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white transition hover:bg-white/20"
        aria-label="Notifications{{ $unreadCount ? ' (' . $unreadCount . ' unread)' : '' }}">
        <x-icon name="bell" class="h-5 w-5" />
        @if ($unreadCount > 0)
            <span class="absolute -right-1 -top-1 flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-gold-400 px-1 text-[11px] font-bold text-maroon-900 ring-2 ring-maroon-700">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="open" x-cloak x-transition
        class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-black/5">
        <div class="flex items-center justify-between border-b-2 border-gold-400 bg-maroon-700 px-4 py-3">
            <p class="font-semibold text-white">Notifications</p>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-gold-300 hover:text-gold-200">Mark all read</button>
                </form>
            @endif
        </div>

        @if ($latest->isEmpty())
            <p class="px-4 py-6 text-center text-sm text-slate-500">No notifications yet.</p>
        @else
            <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                @foreach ($latest as $notification)
                    <li>
                        <a href="{{ route('notifications.open', $notification->id) }}"
                            class="flex items-start gap-3 px-4 py-3 transition hover:bg-maroon-50 {{ $notification->read_at ? '' : 'bg-gold-50/70' }}">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $notification->read_at ? 'bg-slate-100 text-slate-500' : 'bg-maroon-600 text-gold-300' }}">
                                <x-icon :name="$notification->data['icon'] ?? 'bell'" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Update' }}</span>
                                <span class="block text-xs text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                                <span class="block text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <a href="{{ route('notifications.index') }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-sm font-semibold text-maroon-700 hover:bg-maroon-50">
            See all notifications
        </a>
    </div>
</div>
