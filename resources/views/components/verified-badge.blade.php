{{--
    "Verified" badge for mentors whose proof (certificate, portfolio, etc.) was approved by an admin.
    Usage: <x-verified-badge :user="$student" />
    Faster when the query used withCount(['credentials as approved_credentials_count' => ...]).
--}}
@props(['user', 'label' => true])

@php
    $verified = isset($user->approved_credentials_count)
        ? $user->approved_credentials_count > 0
        : $user->isVerifiedMentor();
@endphp

@if ($verified)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full bg-emerald-600 px-2 py-0.5 text-[11px] font-bold text-white shadow-sm']) }}
        title="An admin checked this mentor's proof of skill">
        <x-icon name="badge-check" class="h-3.5 w-3.5" />
        @if ($label)
            Verified
        @endif
    </span>
@endif
