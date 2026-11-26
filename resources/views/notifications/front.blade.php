@extends('layouts.mainfront')
@section('title', 'Notifikasi')

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-3xl mx-auto">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <h1 class="text-3xl font-black text-white">Notifikasi</h1>
                @if ($notifications->total())
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="text-sm font-bold text-indigo-400 hover:underline">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            @if (session('success'))
                <div class="mb-6 p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('success') }}</div>
            @endif

            <ul class="space-y-3">
                @forelse ($notifications as $notification)
                    <li>
                        <a href="{{ route('notifications.open', $notification->id) }}"
                            class="block p-4 rounded-xl border {{ $notification->read_at ? 'bg-slate-800/30 border-white/5' : 'bg-indigo-500/10 border-indigo-500/30' }} hover:bg-white/5">
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="font-bold text-white">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                <span class="text-xs text-slate-400">{{ $notification->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <p class="text-sm text-slate-300 mt-1">{{ $notification->data['message'] ?? '' }}</p>
                        </a>
                    </li>
                @empty
                    <li class="p-10 text-center text-slate-400 rounded-xl bg-slate-800/30 border border-white/5">Belum ada notifikasi.</li>
                @endforelse
            </ul>

            <div class="mt-6">{{ $notifications->links() }}</div>
        </div>
    </section>
@endsection
