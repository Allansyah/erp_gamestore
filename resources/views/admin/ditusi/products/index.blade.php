@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-header bg-gradient-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-box me-2"></i>DITUSI Products</h5>
                <div>
                    <select id="filterGame" class="form-select form-select-sm" style="width:200px;">
                        <option value="">Semua Game</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-4">
                    <table class="table table-bordered align-middle w-100" id="products-table">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="text-center" width="50">No</th>
                                <th>Product Code</th>
                                <th>Game</th>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Active</th>
                                <th class="text-center" width="80">Aksi</th>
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
        let table = $('#products-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('admin.ditusi.products.index') }}",
                data: function(d) {
                    d.game_code = $('#filterGame').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'product_code' },
                { data: 'game_name' },
                { data: 'name' },
                { data: 'price' },
                { data: 'status', orderable: false, searchable: false, className: 'text-center' },
                { data: 'is_active', orderable: false, searchable: false, className: 'text-center' },
                { data: 'action', orderable: false, searchable: false, className: 'text-center' },
            ],
            language: {
                processing: '<div class="spinner-border text-success" role="status"></div>',
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_",
                paginate: { next: "→", previous: "←" }
            }
        });

        $('#filterGame').on('change', function() { table.ajax.reload(); });

        $(document).on('click', '.toggle-active', function() {
            let id = $(this).data('id');
            $.post("{{ url('/admin/ditusi/products') }}/" + id + "/toggle", {
                _token: "{{ csrf_token() }}"
            }).done(function(res) {
                table.ajax.reload();
                Swal.fire('Berhasil!', 'Status diperbarui', 'success');
            });
        });
    </script>
@endpush
