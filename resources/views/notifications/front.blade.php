@extends('layouts.akun')
@section('title', 'Notifikasi')
@section('akun-title', 'Notifikasi')
@section('akun-subtitle')
@endsection

@section('akun-content')
    @php
        $unreadTotal = Auth::user()->unreadNotifications()->count();
        $relativeTime = function ($value): string {
            if (! $value) return '';
            $minutes = (int) now()->diffInMinutes($value);
            if ($minutes < 1) return 'baru saja';
            if ($minutes < 60) return $minutes . ' mnt lalu';
            $hours = intdiv($minutes, 60);
            if ($hours < 24) return $hours . ' jam lalu';
            $days = intdiv($hours, 24);
            return $days === 1 ? 'kemarin' : $days . ' hari lalu';
        };
    @endphp

    <div x-data="{ filter: 'all' }" class="rounded-2xl border border-white/10 bg-navy-900 p-4 sm:p-6">
        <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div role="group" aria-label="Filter notifikasi"
                class="inline-flex self-start rounded-xl border border-white/10 bg-navy-950 p-1">
                <button type="button" @click="filter = 'all'" :aria-pressed="filter === 'all'"
                    class="inline-flex min-h-[44px] items-center rounded-lg px-4 text-sm font-bold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400"
                    :class="filter === 'all' ? 'bg-teal-600 text-white' : 'text-slate-300 hover:text-white'">Semua</button>
                <button type="button" @click="filter = 'unread'" :aria-pressed="filter === 'unread'"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-lg px-4 text-sm font-bold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400"
                    :class="filter === 'unread' ? 'bg-teal-600 text-white' : 'text-slate-300 hover:text-white'">
                    Belum dibaca
                    <span data-notif-count class="rounded-full bg-white/15 px-2 py-0.5 text-[11px] font-extrabold" @if(!$unreadTotal) hidden style="display:none" @endif>{{ $unreadTotal > 99 ? '99+' : $unreadTotal }}</span>
                </button>
            </div>

            @if ($unreadTotal)
                <button type="button" data-notif-read-all data-read-all-url="{{ route('notifications.read-all') }}"
                    class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border border-teal-400/40 bg-teal-500/10 px-4 text-sm font-bold text-teal-300 transition hover:bg-teal-500/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-400">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <ul class="space-y-3">
            @forelse ($notifications as $notification)
                <li x-data="{ read: {{ $notification->read_at ? 'true' : 'false' }} }"
                    x-show="filter === 'all' || !read"
                    @notifications:read-all.window="read = true"
                    class="overflow-hidden rounded-xl border {{ $notification->read_at ? 'border-white/5 bg-navy-800/30' : 'border-teal-500/30 bg-teal-500/10' }}">
                    <a href="{{ route('notifications.open', $notification->id) }}"
                        class="flex min-h-[72px] gap-3 px-4 py-3 transition hover:bg-white/5 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-teal-400">
                        <span class="relative mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-teal-300" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            @unless ($notification->read_at)
                                <span class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-teal-400 ring-2 ring-navy-900"></span>
                            @endunless
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-bold text-white">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                            <span class="mt-0.5 line-clamp-2 block text-xs leading-relaxed text-slate-300">{{ $notification->data['message'] ?? '' }}</span>
                            <time class="mt-1 block text-[11px] text-slate-400" datetime="{{ $notification->created_at?->toISOString() }}">{{ $relativeTime($notification->created_at) }}</time>
                        </span>
                    </a>
                </li>
            @empty
                <li class="rounded-xl border border-white/5 bg-navy-800/30 px-4 py-10 text-center text-sm font-semibold text-slate-400">
                    Belum ada notifikasi
                </li>
            @endforelse
        </ul>

        <div class="mt-6">{{ $notifications->links() }}</div>
    </div>
@endsection
