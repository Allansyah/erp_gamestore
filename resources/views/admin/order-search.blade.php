@extends('layouts.main')

@section('content')
    @php
        $txBadge = [
            'paid' => 'badge-light-success',
            'pending' => 'badge-light-warning',
            'expired' => 'badge-light-secondary',
            'cancelled' => 'badge-light-secondary',
            'failed' => 'badge-light-danger',
            'exception' => 'badge-light-warning',
            'refund_pending' => 'badge-light-info',
            'refunded' => 'badge-light-info',
        ];
        $payBadge = [
            'paid' => 'badge-light-success',
            'pending' => 'badge-light-warning',
            'refund_pending' => 'badge-light-info',
            'refunded' => 'badge-light-info',
        ];
        $refundBadge = [
            'requested' => 'badge-light-warning',
            'approved' => 'badge-light-info',
            'rejected' => 'badge-light-danger',
            'completed' => 'badge-light-success',
        ];
    @endphp

    <div class="card mb-5">
        <div class="card-body">
            <h2 class="fw-bold fs-4 mb-1">Cari Pesanan</h2>
            <p class="text-muted fs-7 mb-5">Cari dengan nomor INV-/JOKI-, Invoice ID Xendit, nama, atau email pembeli.</p>
            <form method="GET" action="{{ route('admin.order-search') }}" class="row g-3 align-items-center">
                <div class="col-lg-9">
                    <input type="search" name="q" value="{{ $q }}" class="form-control form-control-lg form-control-solid"
                        placeholder="Nomor pesanan, Invoice ID, nama, atau email pembeli">
                </div>
                <div class="col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Cari</button>
                    @if ($q)
                        <a href="{{ route('admin.order-search') }}" class="btn btn-light">Hapus</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($canAkun)
        <div class="card mb-5">
            <div class="card-body">
                <h3 class="fw-bold fs-5 mb-4">Pembelian Akun</h3>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="fw-bold text-muted fs-7">
                                <th>Nomor</th>
                                <th>Pembeli</th>
                                <th>Item</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($akun as $trx)
                                <tr>
                                    <td class="font-monospace">{{ $trx->transaction_id }}</td>
                                    <td>{{ $trx->user?->name }}<br><small class="text-muted">{{ $trx->user?->email }}</small></td>
                                    <td>{{ $trx->akunGame?->judul ?? '-' }}</td>
                                    <td>Rp {{ number_format((int) $trx->amount, 0, ',', '.') }}</td>
                                    <td><span class="badge {{ $txBadge[$trx->status] ?? 'badge-light' }}">{{ ucfirst(str_replace('_', ' ', $trx->status)) }}</span></td>
                                    <td><a href="{{ route('finance.index', ['search_query' => $trx->transaction_id]) }}" class="btn btn-sm btn-light-primary">Buka di Finance</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-10">Tidak ada hasil.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($canJoki)
        <div class="card mb-5">
            <div class="card-body">
                <h3 class="fw-bold fs-5 mb-4">Order Joki</h3>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="fw-bold text-muted fs-7">
                                <th>Nomor</th>
                                <th>Pembeli</th>
                                <th>Layanan</th>
                                <th>Total</th>
                                <th>Status bayar &amp; kerja</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($joki as $order)
                                <tr>
                                    <td class="font-monospace">{{ $order->order_number }}</td>
                                    <td>{{ $order->user?->name }}<br><small class="text-muted">{{ $order->user?->email }}</small></td>
                                    <td>{{ $order->service_snapshot['judul'] ?? '-' }}</td>
                                    <td>Rp {{ number_format((int) $order->amount, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge {{ $payBadge[$order->payment_status] ?? 'badge-light' }}">{{ $order->paymentLabel() }}</span>
                                        <span class="badge badge-light-primary">{{ $order->statusLabel() }}</span>
                                    </td>
                                    <td><a href="{{ route('admin.joki-orders.show', $order) }}" class="btn btn-sm btn-light-primary">Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-10">Tidak ada hasil.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @if ($canRefund)
        <div class="card mb-5">
            <div class="card-body">
                <h3 class="fw-bold fs-5 mb-4">Refund</h3>
                <div class="table-responsive">
                    <table class="table table-row-dashed align-middle">
                        <thead>
                            <tr class="fw-bold text-muted fs-7">
                                <th>Pembeli</th>
                                <th>Pesanan</th>
                                <th>Jumlah</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($refunds as $refund)
                                <tr>
                                    <td>{{ $refund->user?->name }}<br><small class="text-muted">{{ $refund->user?->email }}</small></td>
                                    <td class="font-monospace">{{ $refund->referenceNumber() }}</td>
                                    <td>Rp {{ number_format((int) $refund->amount, 0, ',', '.') }}</td>
                                    <td><span class="badge {{ $refundBadge[$refund->status] ?? 'badge-light' }}">{{ $refund->statusLabel() }}</span></td>
                                    <td><a href="{{ route('admin.refunds.show', $refund) }}" class="btn btn-sm btn-light-primary">Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-10">Tidak ada hasil.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
