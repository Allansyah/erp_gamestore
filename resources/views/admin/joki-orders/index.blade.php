@extends('layouts.main')

@section('content')
    @php
        $filters = ['' => 'Semua', 'unassigned' => 'Belum ditugaskan'] + \App\Models\JokiOrder::STATUS_LABELS;
        unset($filters['waiting_payment']);
    @endphp

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-5">
                @foreach ($filters as $value => $label)
                    <a href="{{ route('admin.joki-orders.index', array_filter(['status' => $value])) }}"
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
                                <td><span class="badge badge-light-primary">{{ $order->statusLabel() }}</span></td>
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

            {{ $orders->links() }}
        </div>
    </div>
@endsection
