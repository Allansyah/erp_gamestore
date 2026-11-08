@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-header bg-gradient-warning text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>DITUSI Transactions</h5>
                <div>
                    <select id="filterStatus" class="form-select form-select-sm" style="width:180px;">
                        <option value="">Semua Status</option>
                        <option value="PENDING ORDER">Pending</option>
                        <option value="PROCESS">Process</option>
                        <option value="SUCCESS">Success</option>
                        <option value="REFUNDED">Refunded</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-4">
                    <table class="table table-bordered align-middle w-100" id="transactions-table">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="text-center" width="50">No</th>
                                <th>Reference ID</th>
                                <th>DITUSI ID</th>
                                <th>User</th>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th class="text-center">Status</th>
                                <th>Tanggal</th>
                                <th class="text-center" width="100">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>
    <script>
        let table = $('#transactions-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('admin.ditusi.transactions.index') }}",
                data: function(d) {
                    d.status = $('#filterStatus').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'reference_id' },
                { data: 'ditusi_transaction_id', defaultContent: '-' },
                { data: 'user.name', defaultContent: '-' },
                { data: 'product_name', defaultContent: '-' },
                { data: 'amount' },
                { data: 'status', orderable: false, searchable: false, className: 'text-center' },
                { data: 'created_at' },
                { data: 'action', orderable: false, searchable: false, className: 'text-center' },
            ],
            language: {
                processing: '<div class="spinner-border text-warning" role="status"></div>',
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_",
                paginate: { next: "→", previous: "←" }
            }
        });

        $('#filterStatus').on('change', function() { table.ajax.reload(); });

        $(document).on('click', '.sync-status', function() {
            let id = $(this).data('id');
            $.post("{{ url('/admin/ditusi/transactions') }}/" + id + "/sync", {
                _token: "{{ csrf_token() }}"
            }).done(function(res) {
                table.ajax.reload();
                Swal.fire('Berhasil!', 'Status: ' + res.status, 'success');
            }).fail(function(xhr) {
                Swal.fire('Gagal!', xhr.responseJSON?.message || 'Gagal sync', 'error');
            });
        });
    </script>
@endpush
