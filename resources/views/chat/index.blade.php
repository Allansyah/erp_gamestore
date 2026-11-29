@extends('layouts.akun')
@section('title', 'Chat')
@section('akun-title', 'Chat')
@section('akun-subtitle')
@endsection

@section('akun-content')
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <nav class="space-y-2" aria-label="Daftar percakapan">
                    @php
                        $items = $conversations->reject(fn ($c) => $c->id === $support->id)->prepend($support);
                    @endphp
                    @foreach ($items as $item)
                        @php
                            $count = $unread[$item->id] ?? 0;
                        @endphp
                        <a href="{{ route('chat.show', $item) }}"
                            class="block p-4 rounded-xl border {{ $item->id === $conversation->id ? 'bg-indigo-500/15 border-indigo-500/40' : 'bg-slate-800/40 border-white/10 hover:bg-white/5' }}">
                            <div class="flex justify-between gap-2">
                                <span class="{{ $count ? 'font-bold' : 'font-medium' }} text-white text-sm">{{ $item->title() }}</span>
                                <span data-conv-unread="{{ $item->id }}"
                                    class="bg-emerald-500 text-white text-xs font-bold rounded-full min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center"
                                    @if(!$count) hidden style="display:none" @endif>{{ $count }}</span>
                            </div>
                            <span class="text-xs text-slate-400">{{ $item->last_message_at?->format('d M Y H:i') ?? 'Belum ada pesan' }}</span>
                        </a>
                    @endforeach
                    <p class="text-xs text-slate-500 pt-2">Chat untuk pesanan tertentu bisa dibuka dari halaman detail pesanan.</p>
                </nav>

                <div class="xl:col-span-2">
                    @include('chat.partials.thread', ['conversation' => $conversation, 'dark' => true, 'backUrl' => $backUrl, 'presence' => $presence ?? null])
                </div>
            </div>
@endsection
