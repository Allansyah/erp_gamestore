@extends('layouts.mainfront')
@section('title', 'Chat')

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-6xl mx-auto">
            <h1 class="text-3xl font-black text-white mb-6">Chat</h1>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <nav class="space-y-2" aria-label="Daftar percakapan">
                    @php
                        $items = $conversations->reject(fn ($c) => $c->id === $support->id)->prepend($support);
                    @endphp
                    @foreach ($items as $item)
                        @php
                            $unread = $item->unreadCountFor(auth()->user());
                        @endphp
                        <a href="{{ route('chat.show', $item) }}"
                            class="block p-4 rounded-xl border {{ $item->id === $conversation->id ? 'bg-indigo-500/15 border-indigo-500/40' : 'bg-slate-800/40 border-white/10 hover:bg-white/5' }}">
                            <div class="flex justify-between gap-2">
                                <span class="font-bold text-white text-sm">{{ $item->title() }}</span>
                                @if ($unread)
                                    <span class="px-2 rounded-full bg-red-500 text-white text-xs font-black">{{ $unread }}</span>
                                @endif
                            </div>
                            <span class="text-xs text-slate-400">{{ $item->last_message_at?->format('d M Y H:i') ?? 'Belum ada pesan' }}</span>
                        </a>
                    @endforeach
                    <p class="text-xs text-slate-500 pt-2">Chat untuk pesanan tertentu bisa dibuka dari halaman detail pesanan.</p>
                </nav>

                <div class="md:col-span-2">
                    @include('chat.partials.thread', ['conversation' => $conversation, 'dark' => true, 'backUrl' => $backUrl])
                </div>
            </div>
        </div>
    </section>
@endsection
