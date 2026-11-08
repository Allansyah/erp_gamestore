@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-header bg-gradient-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-gamepad me-2"></i>DITUSI Games</h5>
                <button class="btn btn-light btn-sm" onclick="syncGames()">
                    <i class="fas fa-sync me-1"></i> Sync dari API
                </button>
            </div>
            <div class="card-body p-0">
                <div class="p-4">
                    <table class="table table-bordered align-middle w-100" id="games-table">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="text-center" width="50">No</th>
                                <th>Game Code</th>
                                <th>Title</th>
                                <th class="text-center">Products</th>
                                <th class="text-center">Form Fields</th>
                                <th class="text-center" width="100">Status</th>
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
        let table = $('#games-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('admin.ditusi.games.index') }}",
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'game_code' },
                { data: 'title' },
                { data: 'product_amount', className: 'text-center' },
                { data: 'user_information', orderable: false, searchable: false, className: 'text-center' },
                { data: 'is_active', orderable: false, searchable: false, className: 'text-center' },
                { data: 'action', orderable: false, searchable: false, className: 'text-center' },
            ],
            language: {
                processing: '<div class="spinner-border text-primary" role="status"></div>',
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_",
                paginate: { next: "→", previous: "←" }
            }
        });

        function syncGames() {
            Swal.fire({ title: 'Syncing...', text: 'Mengambil data dari DITUSI API', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            $.post("{{ url('/admin/ditusi/games/sync') }}", {
                _token: "{{ csrf_token() }}"
            }).done(function(res) {
                table.ajax.reload();
                Swal.fire('Berhasil!', res.message || 'Games berhasil disync', 'success');
            }).fail(function(xhr) {
                Swal.fire('Gagal!', xhr.responseJSON?.message || 'Gagal sync', 'error');
            });
        }

        $(document).on('click', '.toggle-active', function() {
            let id = $(this).data('id');
            $.post("{{ url('/admin/ditusi/games') }}/" + id + "/toggle", {
                _token: "{{ csrf_token() }}"
            }).done(function(res) {
                table.ajax.reload();
                Swal.fire('Berhasil!', 'Status diperbarui', 'success');
            });
        });
    </script>
@endpush
