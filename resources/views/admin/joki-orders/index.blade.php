@extends('layouts.main')

@section('content')
    @php
        $filters = ['' => 'Semua', 'active' => 'Aktif', 'unassigned' => 'Belum ditugaskan', 'overdue' => 'Lewat estimasi'] + \App\Models\JokiOrder::STATUS_LABELS;
        unset($filters['waiting_payment']);
    @endphp

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (auth()->user()->isJokiBanned() && ! auth()->user()->can('update joki/orders'))
        <div class="alert alert-danger">Akun penjoki Anda sedang dinonaktifkan (ban) oleh admin. Hubungi admin untuk informasi lebih lanjut.</div>
    @endif

    @if ($workerStats->isNotEmpty())
        <div class="card mb-5">
            <div class="card-body">
                <h4 class="mb-1">Kinerja Penjoki</h4>
                <div class="text-muted mb-4">{{ \App\Models\JokiOrder::RELEASE_WINDOW_DAYS }} hari terakhir. Baris merah = ada indikasi pelanggaran.
                    @can('read joki/violations') <a href="{{ route('admin.joki-violations.index') }}">Kelola pelanggaran &amp; ban &rarr;</a> @endcan</div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead>
                            <tr class="fw-bold">
                                <th>Penjoki</th>
                                <th>Sedang dipegang</th>
                                <th>Selesai</th>
                                <th>Tepat estimasi</th>
                                <th>Lewat estimasi</th>
                                <th>Rata-rata selesai</th>
                                <th>Dilepas</th>
                                <th>Komplain</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($workerStats as $stat)
                                <tr class="{{ $stat->violations ? 'table-danger' : '' }}">
                                    <td>{{ $stat->user->name }} <small class="text-muted">{{ $stat->user->email }}</small></td>
                                    <td>{{ $stat->active }}</td>
                                    <td>{{ $stat->completed }}</td>
                                    <td>{{ $stat->on_time }}</td>
                                    <td class="{{ $stat->late ? 'text-danger fw-bold' : '' }}">{{ $stat->late }}</td>
                                    <td>{{ $stat->avg_hours !== null ? $stat->avg_hours.' jam' : '—' }}</td>
                                    <td>{{ $stat->released }}</td>
                                    <td>{{ $stat->disputed }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            @if (request()->filled('assignee') && auth()->user()->can('update joki/orders'))
                <a href="{{ route('admin.joki-orders.index') }}" class="d-inline-block mb-4">Lihat order semua penjoki</a>
            @endif
            <div class="d-flex flex-wrap gap-2 mb-5">
                @foreach ($filters as $value => $label)
                    <a href="{{ route('admin.joki-orders.index', array_filter(['status' => $value, 'assignee' => request()->integer('assignee')])) }}"
                        class="btn btn-sm {{ (string) request('status') === (string) $value ? 'btn-primary' : 'btn-light' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr class="fw-bold">
                            <th>No. Order</th>
                            <th>Layanan</th>
                            <th>Pembeli</th>
                            <th>Penjoki</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                            <th>Total</th>
                            <th>Dibuat</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td class="font-monospace">{{ $order->order_number }}</td>
                                <td>{{ $order->service_snapshot['judul'] ?? '-' }}<br><small class="text-muted">{{ $order->service_snapshot['game'] ?? '' }}</small></td>
                                <td>{{ $order->user?->name }}</td>
                                <td>{!! $order->assignee ? e($order->assignee->name) : '<span class="badge badge-light-warning">Belum ditugaskan</span>' !!}</td>
                                <td>
                                    <span class="badge badge-light-primary">{{ $order->statusLabel() }}</span>
                                    @if ($order->isEstimateOverdue())
                                        <span class="badge badge-light-warning">Lewat estimasi</span>
                                    @endif
                                </td>
                                <td><span class="badge badge-light">{{ $order->paymentLabel() }}</span></td>
                                <td>Rp {{ number_format($order->amount, 0, ',', '.') }}</td>
                                <td>{{ $order->created_at->format('d M Y H:i') }}</td>
                                <td><a href="{{ route('admin.joki-orders.show', $order) }}" class="btn btn-sm btn-light-primary">Detail</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-10">Tidak ada order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $orders->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
