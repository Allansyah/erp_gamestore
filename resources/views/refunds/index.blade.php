@extends('layouts.mainfront')
@section('title', 'Refund Saya')

@php
    $input = 'w-full px-3 py-2 bg-slate-900 border border-white/10 rounded-lg text-white text-sm';
@endphp

@section('content')
    <section class="min-h-screen pt-32 pb-20 px-4">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-black text-white mb-2">Refund Saya</h1>
            <p class="text-slate-400 mb-6">Status pengajuan pembatalan &amp; pengembalian dana.</p>

            @if (session('success'))
                <div class="mb-6 p-4 rounded-md bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm font-semibold" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error') || $errors->any())
                <div class="mb-6 p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-300 text-sm font-semibold" role="alert">{{ session('error') ?? $errors->first() }}</div>
            @endif

            <div class="space-y-4">
                @forelse ($refunds as $refund)
                    @php
                        $color = ['requested' => 'text-amber-300', 'approved' => 'text-sky-300', 'rejected' => 'text-red-300', 'completed' => 'text-emerald-300'][$refund->status] ?? 'text-white';
                    @endphp
                    <div class="p-5 rounded-xl bg-slate-800/50 border border-white/10 text-sm">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <p class="text-xs text-slate-400">{{ $refund->kindLabel() }} · <span class="font-mono">{{ $refund->referenceNumber() }}</span></p>
                                <p class="text-lg font-black text-white">Rp {{ number_format($refund->amount, 0, ',', '.') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold {{ $color }}">{{ $refund->statusLabel() }}</p>
                                <p class="text-xs text-slate-400">Diajukan {{ $refund->created_at->format('d M Y H:i') }}</p>
                            </div>
                        </div>

                        @if ($refund->reason)
                            <p class="text-slate-300 mt-3">Alasan: {{ $refund->reason }}</p>
                        @endif
                        @if ($refund->status === 'rejected' && $refund->admin_note)
                            <p class="text-red-300 mt-2">Alasan penolakan: {{ $refund->admin_note }}</p>
                        @endif
                        @if ($refund->hasBankDetails())
                            <p class="text-slate-400 mt-2">Rekening: {{ $refund->bank_name }} {{ $refund->maskedAccount() }} a.n. {{ $refund->account_holder }}</p>
                        @endif
                        @if ($refund->deadline())
                            <p class="text-sky-300 mt-2">{{ $refund->status === 'requested' ? 'Ditinjau admin paling lambat' : 'Dana ditransfer paling lambat' }}: {{ $refund->deadline()->format('d M Y H:i') }}</p>
                        @endif
                        @if ($refund->status === 'completed')
                            <p class="text-emerald-300 mt-2">Ditransfer {{ $refund->completed_at?->format('d M Y H:i') }} · ref: {{ $refund->transfer_reference }}
                                @if ($refund->transfer_proof_path)
                                    · <a href="{{ route('refunds.proof', $refund) }}" target="_blank" rel="noopener" class="underline">Lihat bukti transfer</a>
                                @endif
                            </p>
                        @endif

                        @if ($refund->isOpen())
                            <details class="mt-4" @if (! $refund->hasBankDetails()) open @endif>
                                <summary class="cursor-pointer font-bold {{ $refund->hasBankDetails() ? 'text-indigo-400' : 'text-amber-300' }}">
                                    {{ $refund->hasBankDetails() ? 'Ubah data rekening' : 'Lengkapi data rekening agar dana bisa ditransfer' }}
                                </summary>
                                <form method="POST" action="{{ route('refunds.bank', $refund) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-3">
                                    @csrf
                                    <input name="bank_name" required maxlength="100" placeholder="Bank / E-wallet" value="{{ $refund->bank_name }}" class="{{ $input }}">
                                    <input name="account_number" required inputmode="numeric" pattern="[0-9]{5,30}" placeholder="Nomor rekening" class="{{ $input }}">
                                    <input name="account_holder" required maxlength="150" placeholder="Nama pemilik" value="{{ $refund->account_holder }}" class="{{ $input }}">
                                    <button class="md:col-span-3 py-2 bg-indigo-600 hover:bg-indigo-500 rounded-lg font-bold text-white">Simpan Rekening</button>
                                </form>
                            </details>
                        @endif
                    </div>
                @empty
                    <div class="p-10 text-center text-slate-400 rounded-xl bg-slate-800/30 border border-white/5">Belum ada pengajuan refund.</div>
                @endforelse
            </div>

            <div class="mt-6">{{ $refunds->links() }}</div>
        </div>
    </section>
@endsection
