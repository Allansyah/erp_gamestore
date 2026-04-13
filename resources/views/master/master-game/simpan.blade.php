@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('btnTambah')
    @can('create game/master-profile-chrome')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-folder-plus"></i> Tambah Profil Simpan
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="simpan-table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th>Nama Profil</th>
                        <th>Kode</th>
                        <th>Deskripsi</th>
                        <th width="100">Status</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalSimpan" tabindex="-1">
        <div class="modal-dialog modal-md">
            <form id="formSimpan">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Master Simpan Profil</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        {{-- NAMA PROFIL --}}
                        <div class="mb-3">
                            <label class="form-label required">Nama Profil</label>
                            <input type="text" name="name" class="form-control" placeholder="Contoh: Inventory Utama"
                                required>
                        </div>

                        {{-- KODE --}}
                        <div class="mb-3">
                            <label class="form-label required">Kode Unik</label>
                            <input type="text" name="code" class="form-control" placeholder="Contoh: INV-01" required>
                        </div>

                        {{-- DESKRIPSI --}}
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="Keterangan singkat profil ini..."></textarea>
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
            table = $('#simpan-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('game/master-profile-chrome') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'code'
                    },
                    {
                        data: 'description'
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
                $('#formSimpan')[0].reset();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('[name=toggle]').prop('checked', true);
                $('#modalSimpan').modal('show');
            });

            // SIMPAN
            $('#formSimpan').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    url: "{{ url('game/master-profile-chrome') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    success: function() {
                        $('#modalSimpan').modal('hide');
                        table.ajax.reload();
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('game/master-profile-chrome') }}/" + id + "/edit", function(res) {
                    $('[name=id]').val(res.id);
                    $('[name=name]').val(res.name);
                    $('[name=code]').val(res.code);
                    $('[name=description]').val(res.description);
                    $('[name=toggle]').prop('checked', res.is_active == 1);
                    $('[name=mode_form]').val('Ubah');

                    $('#modalSimpan').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                if (!confirm('Hapus profil simpan ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('game/master-profile-chrome') }}/" + id,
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
