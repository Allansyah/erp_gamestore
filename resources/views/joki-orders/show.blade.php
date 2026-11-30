@extends('layouts.akun')
@section('title', 'Pesanan ' . $order->order_number)
@section('akun-title', $order->service_snapshot['judul'] ?? '-')
@section('akun-subtitle')
    {{ $order->service_snapshot['game'] ?? '' }}
@endsection

@section('akun-content')
            <a href="{{ route('joki-orders.index') }}" class="text-sm text-teal-400 hover:text-teal-300 hover:underline">&larr; Semua pesanan joki</a>

            <div class="mt-4 mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs text-slate-400 font-mono">{{ $order->order_number }}</p>
                </div>
                @include('joki-orders.partials.badges', ['order' => $order])
            </div>

            @if ($order->progress_percent !== null)
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-2 text-sm">
                        <span class="text-slate-400">Progres pengerjaan</span>
                        <span class="text-white font-bold">{{ $order->progress_percent }}%</span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full bg-teal-400 transition-all" style="width: {{ $order->progress_percent }}%"></div>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="p-5 rounded-xl bg-navy-800/50 border border-white/10 space-y-2 text-sm">
                    <p class="text-slate-400">Total: <span class="text-white font-bold">Rp {{ number_format($order->amount, 0, ',', '.') }}</span></p>
                    <p class="text-slate-400">ID Game/Username: <span class="text-white font-bold">{{ $order->game_user_id }}</span></p>
                    @if ($order->service_snapshot['estimasi_waktu'] ?? null)
                        <p class="text-slate-400">Estimasi: <span class="text-white">{{ $order->service_snapshot['estimasi_waktu'] }}</span> <span class="text-xs">(perkiraan, bukan jaminan)</span></p>
                    @endif
                    @if ($order->service_snapshot['package_requirement'] ?? null)
                        <p class="text-slate-400">Syarat awal: <span class="text-white">{{ $order->service_snapshot['package_requirement'] }}</span></p>
                    @endif
                    @if ($target = $order->service_snapshot['package_target'] ?? null)
                        <p class="text-slate-400">Target paket: <span class="text-white">{{ $target }}</span></p>
                    @endif
                    @if ($order->estimated_start_at || $order->estimated_finish_at || $order->canUpdateEstimate())
                        @if ($order->status !== 'in_progress' || $order->estimated_start_at)
                            <p class="text-slate-400">Perkiraan mulai: <span class="text-white">{{ $order->estimated_start_at?->format('d/m/Y H:i') ?? 'Belum ditentukan' }}</span></p>
                        @endif
                        <p class="text-slate-400">Perkiraan selesai: <span class="text-white">{{ $order->estimated_finish_at?->format('d/m/Y H:i') ?? 'Belum ditentukan' }}</span></p>
                        @if ($order->estimated_start_at || $order->estimated_finish_at)
                            <p class="text-xs text-slate-400">Zona waktu {{ config('app.timezone') }}</p>
                        @endif
                    @endif
                    <p class="text-slate-400">Penjoki: <span class="text-white">{{ $order->assignee?->name ?? 'Belum ditugaskan' }}</span></p>
                    @if ($order->notes)
                        <p class="text-slate-400">Catatan: <span class="text-white">{{ $order->notes }}</span></p>
                    @endif
                </div>

                <div class="p-5 rounded-xl bg-navy-800/50 border border-white/10 space-y-3 text-sm">
                    @if ($order->payment_status === 'pending')
                        <p class="text-slate-300">Selesaikan pembayaran sebelum {{ $order->expired_at?->format('d M Y H:i') }}.</p>
                        @if ($order->payment_link)
                            <a href="{{ $order->payment_link }}" class="block text-center py-3 bg-teal-600 hover:bg-teal-500 rounded-lg font-black text-white">Bayar Sekarang</a>
                        @endif
                        <form method="POST" action="{{ route('joki-orders.cancel', $order) }}">
                            @csrf
                            <x-confirm-dialog title="Batalkan pesanan ini?"
                                message="Pesanan joki akan dibatalkan dan pembayaran yang tertunda tidak diproses."
                                confirm="Ya, batalkan" cancel="Kembali" tone="danger">
                                <button type="submit"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center py-2 text-red-300 hover:underline font-bold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-400">Batalkan Pesanan</button>
                            </x-confirm-dialog>
                        </form>
                    @elseif ($order->status === 'awaiting_confirmation')
                        <p class="text-slate-300">Penjoki sudah mengirim bukti selesai. Periksa hasilnya, lalu konfirmasi atau ajukan komplain.
                            Tanpa respons, pesanan otomatis selesai {{ \App\Support\StoreSettings::get('rules.joki_auto_complete_days') }} hari setelah bukti dikirim
                            ({{ $order->awaiting_confirmation_at?->copy()->addDays(\App\Support\StoreSettings::get('rules.joki_auto_complete_days'))->format('d M Y H:i') }}).</p>
                        <form method="POST" action="{{ route('joki-orders.confirm', $order) }}">
                            @csrf
                            <button type="submit" class="w-full py-3 bg-emerald-600 hover:bg-emerald-500 rounded-lg font-black text-white">Konfirmasi Selesai</button>
                        </form>
                        <form method="POST" action="{{ route('joki-orders.complain', $order) }}" class="space-y-2">
                            @csrf
                            <textarea name="reason" rows="3" required minlength="10" maxlength="1000"
                                class="w-full px-3 py-2 bg-navy-900 border border-white/10 rounded-lg text-white"
                                placeholder="Jelaskan masalahnya (minimal 10 karakter)">{{ old('reason') }}</textarea>
                            <button type="submit" class="w-full py-2 border border-amber-500/50 text-amber-300 rounded-lg font-bold hover:bg-amber-500/10">Ajukan Komplain</button>
                        </form>
                    @elseif ($order->status === 'disputed')
                        <p class="text-amber-300">Komplain sedang ditinjau admin.</p>
                    @elseif (in_array($order->payment_status, ['refund_pending', 'refunded'], true))
                        <p class="text-slate-300">Pesanan dibatalkan. Status refund: <span class="font-bold text-white">{{ $order->paymentLabel() }}</span>.</p>
                    @else
                        <p class="text-slate-300">Status: <span class="font-bold text-white">{{ $order->statusLabel() }}</span>.</p>
                    @endif

                    {{-- Refund: status pengajuan atau tombol ajukan (keputusan admin) --}}
                    @if ($refund)
                        <div class="p-3 rounded-lg bg-navy-900/60 border border-white/10">
                            <p class="text-slate-300">Refund: <span class="font-bold text-white">{{ $refund->statusLabel() }}</span></p>
                            @if ($refund->isOpen() && ! $refund->hasBankDetails())
                                <p class="text-amber-300 mt-1">Lengkapi data rekening agar dana bisa ditransfer.</p>
                            @endif
                            <a href="{{ route('refunds.index') }}" class="inline-block mt-2 text-teal-400 hover:text-teal-300 font-bold hover:underline">Lihat di Refund Saya</a>
                        </div>
                    @endif
                    @if ($order->payment_status === 'paid' && in_array($order->status, \App\Services\RefundService::JOKI_REFUNDABLE_STATUSES, true) && ! $refund?->isOpen())
                        <a href="{{ route('refunds.create', ['joki', $order->id]) }}" class="block text-center py-2 border border-red-500/40 text-red-300 rounded-lg font-bold hover:bg-red-500/10">Ajukan Pembatalan &amp; Refund</a>
                    @endif
                </div>
            </div>

            @if ($order->status === 'completed' && $order->payment_status === 'paid')
                <a href="{{ route('reviews.create', ['joki', $order->id]) }}" class="inline-flex items-center gap-2 mb-6 mr-2 px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 font-bold text-slate-900 text-sm">
                    ★ Beri / ubah ulasan
                </a>
            @endif
            @if (in_array($order->payment_status, ['paid', 'refund_pending', 'refunded'], true))
                <a href="{{ route('receipts.show', ['joki', $order->id]) }}" class="inline-flex items-center gap-2 mb-6 mr-2 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 font-bold text-white text-sm">
                    Bukti Pembelian
                </a>
            @endif
            @if ($order->payment_status !== 'pending')
                <a href="{{ route('chat.subject', ['joki', $order->id]) }}" class="inline-flex items-center gap-2 mb-6 px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-500 font-bold text-white text-sm">
                    💬 Chat tentang pesanan ini
                </a>
            @endif

            <h2 class="text-xl font-extrabold text-white mb-4">Riwayat Pesanan</h2>
            <ol class="space-y-3">
                @foreach ($order->events as $event)
                    <li class="p-4 rounded-xl bg-navy-800/50 border border-white/10 text-sm">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span class="font-bold text-white">
                                {{ $event->type === 'estimate' ? 'Estimasi diperbarui' : ($event->to_status ? (\App\Models\JokiOrder::STATUS_LABELS[$event->to_status] ?? $event->to_status) : ucfirst($event->type)) }}
                            </span>
                            <span class="text-slate-400">{{ $event->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        @if (in_array($event->type, ['release', 'unassign'], true))
                            {{-- Alasan pelepasan bersifat internal --}}
                            <p class="text-slate-300 mt-1">Order dialihkan ke penjoki lain.</p>
                        @elseif ($event->note)
                            <p class="text-slate-300 mt-1">{{ $event->note }}</p>
                        @endif
                        @if ($event->attachment_path)
                            <a href="{{ route('joki-orders.attachment', [$order, $event]) }}" target="_blank" rel="noopener"
                                class="inline-block mt-2 text-teal-400 hover:text-teal-300 font-bold hover:underline">
                                <img src="{{ route('joki-orders.attachment', [$order, $event]) }}" alt="Foto pembaruan pesanan"
                                    loading="lazy" decoding="async" width="320" height="192"
                                    class="mb-2 h-48 w-80 max-w-full rounded-lg bg-navy-900 object-contain">
                                Lihat bukti ukuran penuh
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
@endsection
