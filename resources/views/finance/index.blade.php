@extends('layouts.main')

@push('css')
    <link href="{{ url('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ url('assets/datatables/buttons.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        .finance-stat {
            background: #fff;
            border-radius: 12px;
            padding: 20px 24px;
            border: 1px solid #f1f1f4;
        }
        .finance-stat-label {
            font-size: 11px;
            color: #a1a5b7;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .finance-stat-value {
            font-size: 22px;
            font-weight: 700;
            color: #1e1e2d;
        }
        .filter-section {
            background: #fff;
            border-radius: 12px;
            border: 1px solid #f1f1f4;
            padding: 20px 24px;
            margin-bottom: 20px;
        }
        .filter-section .form-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #a1a5b7;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .detail-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #a1a5b7;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .detail-value {
            font-size: 14px;
            font-weight: 600;
            color: #1e1e2d;
            margin-bottom: 14px;
        }
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-paid { background: #e8fff3; color: #50cd89; }
        .badge-pending { background: #fff8dd; color: #f6c23e; }
        .badge-failed { background: #fff5f5; color: #f1416c; }
        .badge-expired { background: #f1f1f4; color: #a1a5b7; }
    </style>
@endpush

@section('content')
    {{-- Summary Cards --}}
    <div class="row g-4 mb-5">
        <div class="col-xl-3 col-md-6">
            <div class="finance-stat">
                <div class="finance-stat-label">Total Revenue</div>
                <div class="finance-stat-value" style="color: #5b6ef5;">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="finance-stat">
                <div class="finance-stat-label">Total Transaksi</div>
                <div class="finance-stat-value">{{ $totalTransactions }}</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="finance-stat">
                <div class="finance-stat-label">Rata-rata / Transaksi</div>
                <div class="finance-stat-value" style="color: #50cd89;">Rp {{ number_format($avgOrder, 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="finance-stat">
                <div class="finance-stat-label">Revenue Hari Ini</div>
                <div class="finance-stat-value" style="color: #f6c23e;">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    {{-- Phase 3: jasa joki (angka di atas = jual akun) --}}
    <div class="card mb-5">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <h4 class="mb-0">Jasa Joki</h4>
                @can('read joki/orders')
                    <a href="{{ route('admin.joki-orders.index') }}" class="btn btn-sm btn-light-primary">Kelola Order Joki</a>
                @endcan
            </div>
            <div class="row g-4 mb-4">
                <div class="col-md-3"><div class="finance-stat"><div class="finance-stat-label">Revenue Joki (lunas)</div>
                    <div class="finance-stat-value" style="color: #5b6ef5;">Rp {{ number_format($joki['revenue'], 0, ',', '.') }}</div></div></div>
                <div class="col-md-3"><div class="finance-stat"><div class="finance-stat-label">Order Joki Dibayar</div>
                    <div class="finance-stat-value">{{ $joki['paid_count'] }}</div></div></div>
                <div class="col-md-3"><div class="finance-stat"><div class="finance-stat-label">Menunggu Refund</div>
                    <div class="finance-stat-value" style="color: #f1416c;">{{ $joki['refund_pending'] }}</div></div></div>
                <div class="col-md-3"><div class="finance-stat"><div class="finance-stat-label">Sudah Direfund</div>
                    <div class="finance-stat-value" style="color: #f6c23e;">Rp {{ number_format($joki['refunded'], 0, ',', '.') }}</div></div></div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead>
                        <tr class="fw-bold">
                            <th>No. Order</th><th>Pembeli</th><th>Layanan</th><th>Total</th><th>Pembayaran</th><th>Metode</th><th>Dibayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($joki['recent'] as $order)
                            <tr>
                                <td class="font-monospace">
                                    @can('read joki/orders')
                                        <a href="{{ route('admin.joki-orders.show', $order) }}">{{ $order->order_number }}</a>
                                    @else
                                        {{ $order->order_number }}
                                    @endcan
                                </td>
                                <td>{{ $order->user?->name }}</td>
                                <td>{{ $order->service_snapshot['judul'] ?? '-' }}</td>
                                <td>Rp {{ number_format($order->amount, 0, ',', '.') }}</td>
                                <td><span class="badge badge-light">{{ $order->paymentLabel() }}</span></td>
                                <td>{{ $order->payment_method ?? '-' }}</td>
                                <td>{{ $order->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Belum ada pembayaran joki.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="filter-section" id="filterSection">
        <div class="row g-3 align-items-end">
            <div class="col-xl-2 col-md-4">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="date_from" value="{{ request('date_from') }}">
            </div>
            <div class="col-xl-2 col-md-4">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" class="form-control form-control-sm" id="date_to" value="{{ request('date_to') }}">
            </div>
            <div class="col-xl-2 col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select form-select-sm" id="filter_status">
                    <option value="all">Semua Status</option>
                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="expired" {{ request('status') == 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                    <option value="exception" {{ request('status') == 'exception' ? 'selected' : '' }}>Perlu Review</option>
                    <option value="refund_pending" {{ request('status') == 'refund_pending' ? 'selected' : '' }}>Refund Diproses</option>
                    <option value="refunded" {{ request('status') == 'refunded' ? 'selected' : '' }}>Refunded</option>
                </select>
            </div>
            <div class="col-xl-2 col-md-4">
                <label class="form-label">Metode Pembayaran</label>
                <select class="form-select form-select-sm" id="filter_payment">
                    <option value="all">Semua Metode</option>
                    @foreach($paymentMethods as $method)
                        <option value="{{ $method }}" {{ request('payment_method') == $method ? 'selected' : '' }}>
                            {{ strtoupper($method) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-xl-2 col-md-4">
                <label class="form-label">Cari</label>
                <input type="text" class="form-control form-control-sm" id="search_query"
                       placeholder="ID / Nama / Email" value="{{ request('search_query') }}">
            </div>
            <div class="col-xl-2 col-md-4 d-flex gap-2">
                <button class="btn btn-sm btn-primary fw-bold" id="btnFilter" style="flex:1;">
                    <i class="fas fa-search me-1"></i> Filter
                </button>
                <button class="btn btn-sm btn-light fw-bold" id="btnReset" style="flex:1;">
                    <i class="fas fa-redo me-1"></i> Reset
                </button>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12 d-flex gap-2">
                <a href="#" class="btn btn-sm btn-success fw-bold" id="btnExportCsv">
                    <i class="fas fa-file-csv me-1"></i> Export CSV
                </a>
                <button type="button" class="btn btn-sm btn-info fw-bold" id="btnPrint" style="color:#fff;">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>
        </div>
    </div>

    {{-- DataTable --}}
    <div class="card card-docs flex-row-fluid mb-2">
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <div class="table-responsive">
                <table id="transaction-table" class="table align-middle table-row-bordered fs-6 gy-5">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:50px;">Aksi</th>
                            <th>Transaksi ID</th>
                            <th>Pembeli</th>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Metode</th>
                            <th>Tanggal</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detail Modal --}}
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title fw-bold">Detail Transaksi</h3>
                    <button type="button" class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <span class="svg-icon svg-icon-1">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1" transform="rotate(-45 6 17.3137)" fill="currentColor"/>
                                <rect x="7.41422" y="6" width="16" height="2" rx="1" transform="rotate(45 7.41422 6)" fill="currentColor"/>
                            </svg>
                        </span>
                    </button>
                </div>
                <div class="modal-body" id="detailBody">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-3 text-muted">Memuat data...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ url('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ url('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

    <script>
        $(function () {
            var table = $('#transaction-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route("finance.index") }}',
                    data: function (d) {
                        d.date_from = $('#date_from').val();
                        d.date_to = $('#date_to').val();
                        d.status = $('#filter_status').val();
                        d.payment_method = $('#filter_payment').val();
                        d.search_query = $('#search_query').val();
                    }
                },
                language: {
                    paginate: {
                        previous: '<span class="fas fa-angle-double-left"></span>',
                        next: '<span class="fas fa-angle-double-right"></span>'
                    },
                    search: '',
                    searchPlaceholder: 'Cari transaksi...'
                },
                lengthMenu: [
                    [10, 25, 50, 100, -1],
                    [10, 25, 50, 100, 'All']
                ],
                columns: [
                    { data: 'action', orderable: false, searchable: false, className: 'text-center', width: '50px' },
                    { data: 'transaction_id', orderable: true, searchable: true, width: '200px' },
                    { data: 'buyer', orderable: false, searchable: false, width: '180px' },
                    { data: 'product', orderable: false, searchable: false, width: '180px' },
                    { data: 'amount', orderable: true, searchable: false, width: '130px' },
                    { data: 'status', orderable: true, searchable: false, width: '100px' },
                    { data: 'payment_method', orderable: true, searchable: false, width: '100px' },
                    { data: 'created_at', orderable: true, searchable: false, width: '120px' },
                ],
                order: [[0, 'desc']],
                dom: 'lfrtip',
                buttons: [],
            });

            // Filter button
            $('#btnFilter').on('click', function () {
                table.ajax.reload();
            });

            // Reset button
            $('#btnReset').on('click', function () {
                $('#date_from').val('');
                $('#date_to').val('');
                $('#filter_status').val('all');
                $('#filter_payment').val('all');
                $('#search_query').val('');
                table.ajax.reload();
            });

            // Enter key search
            $('#search_query').on('keypress', function (e) {
                if (e.which === 13) {
                    table.ajax.reload();
                }
            });

            // Export CSV
            $('#btnExportCsv').on('click', function (e) {
                e.preventDefault();
                var params = new URLSearchParams({
                    date_from: $('#date_from').val(),
                    date_to: $('#date_to').val(),
                    status: $('#filter_status').val(),
                    payment_method: $('#filter_payment').val(),
                    search_query: $('#search_query').val(),
                });
                window.location.href = '{{ route("finance.export") }}?' + params.toString();
            });

            // Print
            $('#btnPrint').on('click', function () {
                window.print();
            });

            // Escape HTML untuk semua data dari server (cegah XSS dari nama/email pelanggan)
            function esc(v) {
                return String(v ?? '').replace(/[&<>"']/g, function (c) {
                    return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
                });
            }

            // View Detail
            $(document).on('click', '.view-detail', function () {
                var id = $(this).data('id');
                var $body = $('#detailBody');
                $body.html('<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3 text-muted">Memuat data...</p></div>');
                $('#detailModal').modal('show');

                $.ajax({
                    url: '{{ url("finance/detail") }}/' + id,
                    method: 'GET',
                    success: function (data) {
                        var statusClass = {
                            paid: 'badge-paid',
                            pending: 'badge-pending',
                            failed: 'badge-failed',
                            expired: 'badge-expired',
                        }[data.status] || 'badge-expired';

                        var html = `
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="detail-label">Transaction ID</div>
                                    <div class="detail-value" style="color:#5b6ef5; font-family:monospace;">#${esc(data.transaction_id)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Status</div>
                                    <div class="detail-value">
                                        <span class="badge-status ${statusClass}">
                                            <i class="fas fa-circle" style="font-size:5px;"></i> ${esc(data.status.toUpperCase())}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-12"><hr class="my-0"></div>
                                <div class="col-md-6">
                                    <div class="detail-label">Pembeli</div>
                                    <div class="detail-value">${esc(data.buyer.name)}</div>
                                    <div style="font-size:12px; color:#a1a5b7;">${esc(data.buyer.email)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Jumlah</div>
                                    <div class="detail-value" style="font-size:20px; color:#1e1e2d;">Rp ${esc(data.amount)}</div>
                                </div>
                                <div class="col-12"><hr class="my-0"></div>
                                <div class="col-md-6">
                                    <div class="detail-label">Produk</div>
                                    <div class="detail-value">${esc(data.product.judul)}</div>
                                    <div style="font-size:12px; color:#a1a5b7;">${esc(data.product.game)} / ${esc(data.product.kategori)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Server</div>
                                    <div class="detail-value">${esc(data.product.server)}</div>
                                </div>
                                <div class="col-12"><hr class="my-0"></div>
                                <div class="col-md-6">
                                    <div class="detail-label">Metode Pembayaran</div>
                                    <div class="detail-value">${esc(data.payment_method)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Tanggal Dibuat</div>
                                    <div class="detail-value">${esc(data.created_at)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Tanggal Bayar</div>
                                    <div class="detail-value">${esc(data.paid_at)}</div>
                                </div>
                                <div class="col-md-6">
                                    <div class="detail-label">Expired At</div>
                                    <div class="detail-value">${esc(data.expired_at)}</div>
                                </div>
                        `;

                        if (data.payment_details && typeof data.payment_details === 'object') {
                            html += `<div class="col-12"><hr class="my-0"></div>
                                <div class="col-12">
                                    <div class="detail-label">Payment Details (Xendit)</div>
                                    <pre class="mt-2 p-3 rounded" style="background:#f9f9f9; font-size:11px; max-height:200px; overflow:auto;">${esc(JSON.stringify(data.payment_details, null, 2))}</pre>
                                </div>`;
                        }

                        // Refund manual (PAY-06)
                        if (data.refund && data.refund.amount) {
                            html += `<div class="col-12"><hr class="my-0"></div>
                                <div class="col-md-6"><div class="detail-label">Refund</div>
                                    <div class="detail-value">Rp ${esc(Number(data.refund.amount).toLocaleString('id-ID'))}</div>
                                    <div style="font-size:12px; color:#a1a5b7;">${esc(data.refund.reason)}</div></div>
                                <div class="col-md-6"><div class="detail-label">Referensi / Waktu</div>
                                    <div class="detail-value">${esc(data.refund.reference || '-')}</div>
                                    <div style="font-size:12px; color:#a1a5b7;">Diajukan ${esc(data.refund.requested_at || '-')} · Selesai ${esc(data.refund.refunded_at || '-')}</div></div>`;
                        }
                        if (data.can_manage_refund && ['paid', 'exception'].includes(data.status)) {
                            html += `<div class="col-12"><hr class="my-0"></div>
                                <div class="col-12"><div class="detail-label">Ajukan Refund</div>
                                    <div class="row g-2 mt-1">
                                        <div class="col-md-4"><input type="number" min="1" class="form-control form-control-sm" id="refund_amount" value="${esc(data.amount_raw)}" aria-label="Nominal refund"></div>
                                        <div class="col-md-8"><input type="text" maxlength="1000" class="form-control form-control-sm" id="refund_reason" placeholder="Alasan refund" aria-label="Alasan refund"></div>
                                    </div>
                                    <button class="btn btn-sm btn-light-warning mt-2 refund-action" data-action="request" data-id="${esc(data.id)}">Ajukan Refund</button>
                                    <div class="text-muted fs-8 mt-1">Status menjadi "Refund Diproses". Kembalikan dana di luar sistem, lalu konfirmasi dengan referensi bukti.</div></div>`;
                        }
                        if (data.can_manage_refund && data.status === 'refund_pending') {
                            html += `<div class="col-12"><hr class="my-0"></div>
                                <div class="col-12"><div class="detail-label">Konfirmasi Refund</div>
                                    <input type="text" maxlength="255" class="form-control form-control-sm mt-1" id="refund_reference" placeholder="Referensi bukti transfer refund" aria-label="Referensi bukti refund">
                                    <button class="btn btn-sm btn-light-success mt-2 refund-action" data-action="confirm" data-id="${esc(data.id)}">Dana Sudah Dikembalikan</button>
                                    <button class="btn btn-sm btn-light-danger mt-2 refund-action" data-action="cancel" data-id="${esc(data.id)}">Batalkan Refund</button></div>`;
                        }

                        html += '</div>';
                        $body.html(html);
                    },
                    error: function () {
                        $body.html('<div class="text-center py-5 text-danger"><i class="fas fa-exclamation-triangle fa-3x mb-3"></i><p>Gagal memuat data transaksi.</p></div>');
                    }
                });
            });

            // Aksi refund (request / confirm / cancel)
            $(document).on('click', '.refund-action', function () {
                var id = $(this).data('id');
                var action = $(this).data('action');
                var payload = {};
                if (action === 'request') {
                    payload = { refund_amount: $('#refund_amount').val(), refund_reason: $('#refund_reason').val() };
                } else if (action === 'confirm') {
                    payload = { refund_reference: $('#refund_reference').val() };
                }
                if (!confirm('Lanjutkan aksi refund ini?')) return;

                $.ajax({
                    url: '{{ url("finance/refund") }}/' + id + '/' + action,
                    method: 'POST',
                    data: payload,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function () {
                        $('#detailModal').modal('hide');
                        table.ajax.reload(null, false);
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && (xhr.responseJSON.message)) || 'Gagal memproses refund.';
                        alert(msg);
                    }
                });
            });
        });
    </script>
@endpush
