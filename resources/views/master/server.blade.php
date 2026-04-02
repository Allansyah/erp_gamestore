@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

{{-- BUTTON TAMBAH --}}
@section('btnTambah')
    @can('create game/master-server')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-server"></i> Tambah Server
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            {{-- ID tabel diubah menjadi server-table sesuai DataTable --}}
            <table class="table table-bordered align-middle" id="server-table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Game</th>
                        <th>Nama Server</th>
                        <th>Code</th>
                        <th width="100">Status</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalServer" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="formServer">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Master Server Game</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        {{-- GAME --}}
                        <div class="mb-3">
                            <label class="form-label required">Game</label>
                            <select name="kategori_game_id" class="form-control" required>
                                <option value="">-- Pilih Game --</option>
                                @foreach ($games as $game)
                                    <option value="{{ $game->id }}">{{ $game->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- NAMA SERVER --}}
                        <div class="mb-3">
                            <label class="form-label required">Nama Server</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Indonesia"
                                required>
                        </div>

                        {{-- CODE SERVER --}}
                        <div class="mb-3">
                            <label class="form-label required">Code Server</label>
                            <input type="text" name="code" class="form-control" placeholder="Contoh: id, usa, sea"
                                required>
                        </div>

                        {{-- STATUS --}}
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="toggle" value="1" checked>
                            <label class="form-check-label">Aktif</label>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>

    <script>
        let table;

        $(function() {

            // DATATABLE
            table = $('#server-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('game/master-server') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'game',
                        name: 'kategoriGame.name' // Nama kolom relasi untuk sorting/search
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'code'
                    },
                    {
                        data: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            // TOMBOL TAMBAH
            $('#btnTambah').on('click', function() {
                $('#formServer')[0].reset();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('[name=toggle]').prop('checked', true);
                $('#modalServer').modal('show');
            });

            // SIMPAN
            $('#formServer').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    url: "{{ url('game/master-server') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    success: function() {
                        $('#modalServer').modal('hide');
                        table.ajax.reload();
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('game/master-server') }}/" + id + "/edit", function(res) {
                    $('[name=id]').val(res.id);
                    $('[name=kategori_game_id]').val(res.kategori_game_id);
                    $('[name=name]').val(res.name);
                    $('[name=code]').val(res.code);
                    $('[name=toggle]').prop('checked', res.is_active == 1);
                    $('[name=mode_form]').val('Ubah');

                    $('#modalServer').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                if (!confirm('Hapus server ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('game/master-server') }}/" + id,
                    method: "DELETE",
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function() {
                        table.ajax.reload();
                    }
                });
            });

        });
    </script>
@endpush
