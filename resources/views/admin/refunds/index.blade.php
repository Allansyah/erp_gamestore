@extends('layouts.main')

@section('content')
    @php
        $badge = ['requested' => 'badge-light-warning', 'approved' => 'badge-light-info', 'rejected' => 'badge-light-danger', 'completed' => 'badge-light-success'];
    @endphp

    <div class="row g-5 mb-5">
        @foreach (\App\Models\RefundRequest::STATUS_LABELS as $status => $label)
            <div class="col-6 col-lg-3">
                <a href="{{ route('admin.refunds.index', ['status' => $status]) }}" class="card card-body text-gray-800 text-hover-primary">
                    <div class="fs-2 fw-bold">{{ $counts[$status] ?? 0 }}</div>
                    <div class="text-muted">{{ $label }}</div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-3 mb-5">
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\RefundRequest::STATUS_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="overdue" value="1" id="overdue" class="form-check-input" @checked(request()->boolean('overdue'))>
                        <label for="overdue" class="form-check-label">Lewat batas</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <select name="kind" class="form-select">
                        <option value="">Semua jenis</option>
                        <option value="joki" @selected(request('kind') === 'joki')>Jasa Joki</option>
                        <option value="akun" @selected(request('kind') === 'akun')>Pembelian Akun</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="No. order / transaksi, nama atau email pembeli">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1">Filter</button>
                    <a href="{{ route('admin.refunds.index') }}" class="btn btn-light">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr class="fw-bold">
                            <th>Diajukan</th>
                            <th>Jenis</th>
                            <th>No. Pesanan</th>
                            <th>Pembeli</th>
                            <th>Nominal</th>
                            <th>Asal</th>
                            <th>Rekening</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($refunds as $refund)
                            <tr class="{{ $refund->isOverdue() ? 'table-danger' : '' }}">
                                <td>{{ $refund->created_at->format('d M Y H:i') }}</td>
                                <td>{{ $refund->kindLabel() }}</td>
                                <td class="font-monospace">{{ $refund->referenceNumber() }}</td>
                                <td>{{ $refund->user?->name }}<br><small class="text-muted">{{ $refund->user?->email }}</small></td>
                                <td>Rp {{ number_format($refund->amount, 0, ',', '.') }}</td>
                                <td>{{ $refund->initiated_by === 'customer' ? 'Pengajuan pembeli' : 'Dibatalkan admin' }}</td>
                                <td>{!! $refund->hasBankDetails() ? '<span class="badge badge-light-success">Lengkap</span>' : '<span class="badge badge-light-warning">Belum ada</span>' !!}</td>
                                <td><span class="badge {{ $badge[$refund->status] ?? 'badge-light' }}">{{ $refund->statusLabel() }}</span>
                                    @if ($refund->isOverdue())
                                        <br><span class="badge badge-danger mt-1">Lewat batas {{ $refund->deadline()->format('d M H:i') }}</span>
                                    @elseif ($refund->deadline())
                                        <br><small class="text-muted">Batas {{ $refund->deadline()->format('d M H:i') }}</small>
                                    @endif
                                </td>
                                <td><a href="{{ route('admin.refunds.show', $refund) }}" class="btn btn-sm btn-light-primary">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-10">Tidak ada pengajuan refund.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $refunds->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
