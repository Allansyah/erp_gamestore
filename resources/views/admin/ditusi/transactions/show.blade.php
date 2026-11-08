@extends('layouts.main')

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4">
            <div class="card-header bg-gradient-warning text-white">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>Detail Transaksi: {{ $transaction->reference_id }}</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr><th width="180">Reference ID</th><td>: {{ $transaction->reference_id }}</td></tr>
                            <tr><th>DITUSI Transaction ID</th><td>: {{ $transaction->ditusi_transaction_id ?? '-' }}</td></tr>
                            <tr><th>User</th><td>: {{ $transaction->user->name ?? '-' }}</td></tr>
                            <tr><th>Produk</th><td>: {{ $transaction->product_name }}</td></tr>
                            <tr><th>Game</th><td>: {{ $transaction->game_name }}</td></tr>
                            <tr><th>Product Code</th><td>: {{ $transaction->product_code }}</td></tr>
                            <tr><th>Amount</th><td>: {{ $transaction->amount }}</td></tr>
                            <tr><th>Initial Price</th><td>: Rp {{ number_format($transaction->initial_price ?? 0, 0, ',', '.') }}</td></tr>
                            <tr><th>Gross Amount</th><td>: Rp {{ number_format($transaction->gross_amount ?? 0, 0, ',', '.') }}</td></tr>
                            <tr><th>Status</th><td>:
                                @switch($transaction->status)
                                    @case('SUCCESS')
                                        <span class="badge bg-success fs-6">SUCCESS</span>
                                        @break
                                    @case('PENDING ORDER')
                                        <span class="badge bg-warning fs-6">PENDING ORDER</span>
                                        @break
                                    @case('PROCESS')
                                        <span class="badge bg-info fs-6">PROCESS</span>
                                        @break
                                    @case('REFUNDED')
                                        <span class="badge bg-danger fs-6">REFUNDED</span>
                                        @break
                                    @default
                                        <span class="badge bg-secondary fs-6">{{ $transaction->status }}</span>
                                @endswitch
                            </td></tr>
                            <tr><th>Error Message</th><td>: {{ $transaction->error_message ?? '-' }}</td></tr>
                            <tr><th>End User IP</th><td>: {{ $transaction->end_user_ip ?? '-' }}</td></tr>
                            <tr><th>Created At</th><td>: {{ $transaction->created_at->format('d M Y H:i:s') }}</td></tr>
                            <tr><th>Paid At</th><td>: {{ $transaction->paid_at ? $transaction->paid_at->format('d M Y H:i:s') : '-' }}</td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold">Form Details</h6>
                        <pre class="bg-light p-3 rounded">{{ json_encode($transaction->form_details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
                <hr>
                <a href="{{ route('admin.ditusi.transactions.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
            </div>
        </div>
    </div>
@endsection
