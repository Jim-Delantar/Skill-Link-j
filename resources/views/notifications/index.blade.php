<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
                <p class="mt-1 text-sm text-slate-500">Updates about your sessions, requests, and credentials.</p>
            </div>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-gold-400 px-4 py-2.5 text-sm font-bold text-maroon-900 shadow-sm hover:bg-gold-300">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6">
        <x-flash />

        <x-panel>
            @if ($notifications->isEmpty())
                <x-empty-state icon="bell">No notifications yet. You will see updates here.</x-empty-state>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($notifications as $notification)
                        <li>
                            <a href="{{ route('notifications.open', $notification->id) }}"
                                class="-mx-2 flex items-start gap-3 rounded-xl px-2 py-3 transition hover:bg-maroon-50/60 {{ $notification->read_at ? '' : 'bg-gold-50/60' }}">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $notification->read_at ? 'bg-slate-100 text-slate-500' : 'bg-maroon-600 text-gold-300' }}">
                                    <x-icon :name="$notification->data['icon'] ?? 'bell'" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $notification->data['title'] ?? 'Update' }}</span>
                                        @unless ($notification->read_at)
                                            <span class="h-2 w-2 rounded-full bg-maroon-600" aria-label="Unread"></span>
                                        @endunless
                                    </span>
                                    <span class="block text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</span>
                                    <span class="block text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4">{{ $notifications->links() }}</div>
            @endif
        </x-panel>
    </div>
</x-app-layout>
