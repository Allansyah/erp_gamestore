@extends('layouts.main')

@section('content')
    @php
        $item = $refund->refundable;
        $isJoki = $item instanceof \App\Models\JokiOrder;
        $canManage = auth()->user()->can('update finance/refunds');
    @endphp

    <a href="{{ route('admin.refunds.index') }}" class="btn btn-sm btn-light mb-5">&larr; Semua refund</a>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error') || $errors->any())
        <div class="alert alert-danger">{{ session('error') ?? $errors->first() }}</div>
    @endif

    <div class="row g-5">
        <div class="col-lg-6">
            <div class="card mb-5">
                <div class="card-body">
                    <h3 class="mb-4">Refund {{ $refund->kindLabel() }}</h3>
                    <table class="table table-sm mb-0">
                        <tr><th>Status</th><td><strong>{{ $refund->statusLabel() }}</strong>
                            @if ($refund->deadline())
                                <br><span class="{{ $refund->isOverdue() ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ $refund->status === 'requested' ? 'Batas tinjau' : 'Batas transfer' }}: {{ $refund->deadline()->format('d M Y H:i') }}{{ $refund->isOverdue() ? ' — LEWAT BATAS' : '' }}</span>
                            @elseif ($refund->status === 'approved')
                                <br><span class="text-muted">Batas transfer dimulai setelah pembeli melengkapi rekening.</span>
                            @endif
                        </td></tr>
                        <tr><th>No. Pesanan</th><td class="font-monospace">
                            @if ($isJoki)
                                <a href="{{ route('admin.joki-orders.show', $item) }}">{{ $item->order_number }}</a>
                            @else
                                {{ $item?->transaction_id }}
                            @endif
                        </td></tr>
                        <tr><th>Status pesanan</th><td>{{ $isJoki ? $item->statusLabel() . ' · ' . $item->paymentLabel() : strtoupper($item?->status ?? '-') }}</td></tr>
                        <tr><th>Pembeli</th><td>{{ $refund->user?->name }} ({{ $refund->user?->email }})</td></tr>
                        <tr><th>Nominal refund</th><td class="fw-bold">Rp {{ number_format($refund->amount, 0, ',', '.') }} <small class="text-muted">(100% dari yang dibayar)</small></td></tr>
                        <tr><th>Asal</th><td>{{ $refund->initiated_by === 'customer' ? 'Diajukan pembeli' : 'Dibatalkan admin' }} · {{ $refund->created_at->format('d M Y H:i') }}</td></tr>
                        <tr><th>Alasan</th><td>{{ $refund->reason ?: '-' }}</td></tr>
                        @if ($refund->reviewer)
                            <tr><th>Ditinjau</th><td>{{ $refund->reviewer->name }} · {{ $refund->reviewed_at?->format('d M Y H:i') }}</td></tr>
                        @endif
                        @if ($refund->admin_note)
                            <tr><th>Catatan admin</th><td>{{ $refund->admin_note }}</td></tr>
                        @endif
                        <tr><th>Rekening tujuan</th><td>
                            @if ($refund->hasBankDetails())
                                {{ $refund->bank_name }} · <span class="font-monospace">{{ $refund->account_number }}</span> · a.n. {{ $refund->account_holder }}
                            @else
                                <span class="badge badge-light-warning">Belum diisi pembeli</span>
                            @endif
                        </td></tr>
                        @if ($refund->status === 'completed')
                            <tr><th>Transfer</th><td>{{ $refund->completer?->name }} · {{ $refund->completed_at?->format('d M Y H:i') }} · ref: {{ $refund->transfer_reference }}
                                @if ($refund->transfer_proof_path)
                                    · <a href="{{ route('refunds.proof', $refund) }}" target="_blank" rel="noopener">Bukti transfer</a>
                                @endif
                            </td></tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            @if ($canManage && $refund->status === 'requested')
                <form method="POST" action="{{ route('admin.refunds.approve', $refund) }}" class="card card-body mb-5"
                    onsubmit="return confirm('Setujui refund? Pesanan akan dibatalkan.')">
                    @csrf
                    <h5 class="text-success">1. Setujui</h5>
                    <div class="form-text mb-3">Pesanan dibatalkan dan dana Rp {{ number_format($refund->amount, 0, ',', '.') }} wajib dikembalikan.
                        @unless ($isJoki) Untuk pembelian akun, pastikan akses akun sudah diamankan/diambil kembali sebelum menyetujui. @endunless</div>
                    <textarea name="note" class="form-control mb-3" rows="2" maxlength="1000" placeholder="Catatan (opsional, terlihat pembeli)"></textarea>
                    <button class="btn btn-success">Setujui Refund</button>
                </form>
                <form method="POST" action="{{ route('admin.refunds.reject', $refund) }}" class="card card-body mb-5">
                    @csrf
                    <h5 class="text-danger">Tolak</h5>
                    <textarea name="reason" class="form-control mb-3" rows="2" required minlength="10" maxlength="1000" placeholder="Alasan penolakan (terlihat pembeli)"></textarea>
                    <button class="btn btn-light-danger">Tolak Pengajuan</button>
                </form>
            @endif

            @if ($canManage && $refund->isOpen())
                <form method="POST" action="{{ route('admin.refunds.bank', $refund) }}" class="card card-body mb-5">
                    @csrf
                    <h5>Data Rekening</h5>
                    <div class="form-text mb-3">Diisi pembeli dari halaman "Refund Saya". Isi di sini hanya bila pembeli mengirimkannya lewat kanal resmi.</div>
                    <input name="bank_name" class="form-control mb-2" required maxlength="100" placeholder="Bank / E-wallet" value="{{ $refund->bank_name }}">
                    <input name="account_number" class="form-control mb-2" required inputmode="numeric" pattern="[0-9]{5,30}" placeholder="Nomor rekening" value="{{ $refund->account_number }}">
                    <input name="account_holder" class="form-control mb-3" required maxlength="150" placeholder="Nama pemilik" value="{{ $refund->account_holder }}">
                    <button class="btn btn-light-primary">Simpan Rekening</button>
                </form>
            @endif

            @if ($canManage && $refund->status === 'approved')
                <form method="POST" action="{{ route('admin.refunds.complete', $refund) }}" enctype="multipart/form-data" class="card card-body mb-5">
                    @csrf
                    <h5 class="text-primary">2. Tandai Sudah Ditransfer</h5>
                    @if (! $refund->hasBankDetails())
                        <div class="alert alert-warning">Data rekening belum lengkap.</div>
                    @endif
                    <div class="form-text mb-3">Transfer Rp {{ number_format($refund->amount, 0, ',', '.') }} secara manual, lalu catat no. referensi dan unggah bukti.</div>
                    <input type="text" name="transfer_reference" class="form-control mb-3" required maxlength="255" placeholder="No. referensi transfer">
                    <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" class="form-control mb-1" required>
                    <div class="form-text mb-3">Bukti transfer (JPG/PNG/WEBP, maks. 5 MB). Hanya terlihat pembeli dan pengelola refund.</div>
                    <button class="btn btn-primary" @disabled(! $refund->hasBankDetails())>Refund Selesai</button>
                </form>
            @endif

            <div class="card">
                <div class="card-body">
                    <h5 class="mb-4">Riwayat</h5>
                    @forelse ($history as $log)
                        <div class="border-start border-3 border-primary ps-4 mb-4">
                            <div class="d-flex justify-content-between flex-wrap">
                                <strong>{{ $log->description }}</strong>
                                <span class="text-muted">{{ $log->created_at->format('d M Y H:i') }} · {{ $log->causer?->name ?? 'Sistem' }}</span>
                            </div>
                            @if ($log->properties->has('attributes'))
                                <small class="text-muted">status: {{ $log->properties['attributes']['status'] ?? '-' }}</small>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted">Belum ada riwayat.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
