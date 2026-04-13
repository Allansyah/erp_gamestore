@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

{{-- BUTTON TAMBAH --}}
@section('btnTambah')
    @can('create game/master-game-akun')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-list-check"></i> Tambah Kategori
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="kategori-akun-table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Game</th>
                        <th>Nama Tipe</th>
                        <th>Kode</th> <!-- TAMBAHKAN INI -->

                        <th>Deskripsi</th>
                        <th width="100">Status</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalKategoriAkun" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="formKategoriAkun">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Kategori Akun Game</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        {{-- GAME --}}
                        <div class="mb-3">
                            <label class="form-label required">Game</label>
                            <select name="game_id" class="form-control" required>
                                <option value="">-- Pilih Game --</option>
                                @foreach ($games as $game)
                                    <option value="{{ $game->id }}">{{ $game->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- NAMA TIPE --}}
                        <div class="mb-3">
                            <label class="form-label required">Nama Tipe Akun</label>
                            <input type="text" name="nama_tipe" class="form-control" required>
                        </div>

                        {{-- DESKRIPSI --}}
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="4"></textarea>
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
            table = $('#kategori-akun-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('game/master-game-akun') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'game',
                        name: 'game.name'
                    },
                    {
                        data: 'nama_tipe'
                    },
                    {
                        data: 'kode_display',
                        orderable: false
                    }, // Tambahkan ini
                    {
                        data: 'deskripsi'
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
                $('#formKategoriAkun')[0].reset();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('[name=toggle]').prop('checked', true);
                $('#modalKategoriAkun').modal('show');
            });

            // SIMPAN
            $('#formKategoriAkun').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    url: "{{ url('game/master-game-akun') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    success: function() {
                        $('#modalKategoriAkun').modal('hide');
                        table.ajax.reload();
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('game/master-game-akun') }}/" + id + "/edit", function(res) {
                    $('[name=id]').val(res.id);
                    $('[name=game_id]').val(res.game_id);
                    $('[name=nama_tipe]').val(res.nama_tipe);
                    $('[name=deskripsi]').val(res.deskripsi);
                    $('[name=toggle]').prop('checked', res.is_active == 1);
                    $('[name=mode_form]').val('Ubah');

                    $('#modalKategoriAkun').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                if (!confirm('Hapus tipe akun ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('game/master-game-akun') }}/" + id,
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
