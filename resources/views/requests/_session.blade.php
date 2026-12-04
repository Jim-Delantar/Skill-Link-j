@if ($item->status === 'accepted')
    @php $sess = $item->session; @endphp

    <div class="mt-3">
        @if ($sess && $sess->status === 'scheduled')
            <div class="flex flex-wrap items-center gap-2 rounded-xl bg-sky-50 px-3 py-2 text-sm text-sky-800">
                <x-icon name="calendar" class="h-4 w-4" />
                <span>Session on {{ $sess->scheduled_at->format('D, M j, Y \a\t g:i A') }}</span>
                <a href="{{ route('sessions.index') }}" class="font-medium underline">View sessions</a>
            </div>
        @elseif ($sess && $sess->status === 'completed')
            <div class="flex flex-wrap items-center gap-2 rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                <x-icon name="check" class="h-4 w-4" />
                <span>Session completed.</span>
                <a href="{{ route('sessions.index') }}" class="font-medium underline">View sessions</a>
            </div>
        @else
            <a href="{{ route('sessions.create', $item) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-maroon-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-maroon-500">
                <x-icon name="calendar" class="h-4 w-4" />
                Schedule session
            </a>
        @endif
    </div>
@endif