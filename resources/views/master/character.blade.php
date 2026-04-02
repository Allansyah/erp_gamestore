@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('btnTambah')
    @can('create game/master-character')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-users"></i> Tambah Character
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="character-table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Game</th>
                        <th>Nama Character</th>
                        <th>Rarity</th>
                        <th>Element</th>
                        <th width="100">Status</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalCharacter" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="formCharacter">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Master Character</h5>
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

                        {{-- NAMA CHARACTER --}}
                        <div class="mb-3">
                            <label class="form-label required">Nama Character</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Ling" required>
                        </div>

                        {{-- RARITY --}}
                        <div class="mb-3">
                            <label class="form-label required">Rarity (Bintang)</label>
                            <select name="rarity" class="form-control" required>
                                <option value="">-- Pilih Rarity --</option>
                                <option value="1">⭐ (1 Bintang)</option>
                                <option value="2">⭐⭐ (2 Bintang)</option>
                                <option value="3">⭐⭐⭐ (3 Bintang)</option>
                                <option value="4">⭐⭐⭐⭐ (4 Bintang)</option>
                                <option value="5">⭐⭐⭐⭐⭐ (5 Bintang)</option>
                            </select>
                        </div>

                        {{-- ELEMENT --}}
                        <div class="mb-3">
                            <label class="form-label required">Element</label>
                            <input type="text" name="element" class="form-control" placeholder="Contoh: Api, Air, Angin"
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
            table = $('#character-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('game/master-character') }}",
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
                        data: 'name'
                    },
                    {
                        data: 'rarity_display', // Menggunakan kolom custom di DataTable
                        name: 'rarity'
                    },
                    {
                        data: 'element'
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
                $('#formCharacter')[0].reset();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('[name=toggle]').prop('checked', true);
                $('#modalCharacter').modal('show');
            });

            // SIMPAN
            $('#formCharacter').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    url: "{{ url('game/master-character') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    success: function() {
                        $('#modalCharacter').modal('hide');
                        table.ajax.reload();
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('game/master-character') }}/" + id + "/edit", function(res) {
                    $('[name=id]').val(res.id);
                    $('[name=game_id]').val(res.game_id);
                    $('[name=name]').val(res.name);
                    $('[name=rarity]').val(res.rarity);
                    $('[name=element]').val(res.element);
                    $('[name=toggle]').prop('checked', res.is_active == 1);
                    $('[name=mode_form]').val('Ubah');

                    $('#modalCharacter').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                if (!confirm('Hapus character ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('game/master-character') }}/" + id,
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
