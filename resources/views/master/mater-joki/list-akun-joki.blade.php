@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

@section('btnTambah')
    @can('create joki/master-joki')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-plus"></i> Tambah Layanan Joki
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="list-joki-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Game</th>
                        <th>Judul Layanan</th>
                        <th>Deskripsi</th>
                        <th>Harga</th>
                        <th>Estimasi</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalJoki" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form id="formJoki" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Form Layanan Joki</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            {{-- Baris 1: Game & Judul --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Game</label>
                                <select name="game_id" id="selectGame" class="form-control" required>
                                    <option value="">-- Pilih Game --</option>
                                    @foreach ($games as $game)
                                        <option value="{{ $game->id }}">{{ $game->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label required">Judul Layanan</label>
                                <input type="text" name="judul" class="form-control"
                                    placeholder="Contoh: Joki Rank Mythic" required>
                            </div>

                            {{-- Baris 2: Gambar --}}
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Gambar Layanan</label>
                                <input type="file" name="image" id="imageInput" class="form-control" accept="image/*">
                                <div id="imagePreview" class="mt-2" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview"
                                        style="max-width: 200px; max-height: 200px;" class="rounded">
                                    <button type="button" id="removeImage" class="btn btn-sm btn-danger mt-1">Hapus
                                        Gambar</button>
                                </div>
                                <small class="text-muted">Format: JPEG, PNG, JPG, GIF (Max 2MB)</small>
                            </div>

                            {{-- Baris 3: Harga & Estimasi --}}
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Harga</label>
                                <input type="number" name="harga" class="form-control" value="0" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Estimasi Waktu</label>
                                <input type="text" name="estimasi_waktu" class="form-control"
                                    placeholder="Contoh: 1-2 Hari">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="ready">Ready</option>
                                    <option value="proses">Proses</option>
                                    <option value="selesai">Selesai</option>
                                    <option value="batal">Batal</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="package_requirement" class="form-label">Syarat awal paket</label>
                                <input name="package_requirement" id="package_requirement" maxlength="255" class="form-control"
                                    placeholder="Misalnya, mulai dari Epic V">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="package_target" class="form-label">Target atau hasil paket</label>
                                <input name="package_target" id="package_target" maxlength="255" class="form-control"
                                    placeholder="Misalnya, mencapai Legend V">
                            </div>

                            {{-- Baris 4: Deskripsi --}}
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="4" placeholder="Deskripsi lengkap layanan joki..."></textarea>
                            </div>

                            {{-- Switch --}}
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1"
                                        id="switchActive" checked>
                                    <label class="form-check-label" for="switchActive">Aktif</label>
                                </div>
                            </div>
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
        let currentImagePath = null;

        $(function() {
            table = $('#list-joki-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('joki/master-joki') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'image_display',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'game',
                        name: 'game.name'
                    },
                    {
                        data: 'judul',
                        name: 'judul'
                    },
                    {
                        data: 'deskripsi_short',
                        name: 'deskripsi'
                    },
                    {
                        data: 'harga_format',
                        name: 'harga'
                    },
                    {
                        data: 'estimasi_waktu',
                        name: 'estimasi_waktu'
                    },
                    {
                        data: 'status_display',
                        orderable: false
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    },
                ]
            });

            // Preview gambar
            $('#imageInput').on('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        $('#previewImg').attr('src', e.target.result);
                        $('#imagePreview').show();
                    }
                    reader.readAsDataURL(file);
                } else {
                    $('#imagePreview').hide();
                }
            });

            // Hapus gambar
            $('#removeImage').on('click', function() {
                $('#imageInput').val('');
                $('#imagePreview').hide();
                currentImagePath = null;
            });

            // Reset form modal
            $('#modalJoki').on('hidden.bs.modal', function() {
                $('#formJoki')[0].reset();
                $('#imageInput').val('');
                $('#imagePreview').hide();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('#selectGame').val('').trigger('change');
            });

            // TOMBOL TAMBAH
            $('#btnTambah').on('click', function() {
                $('#modalJoki').modal('show');
            });

            // SIMPAN
            $('#formJoki').on('submit', function(e) {
                e.preventDefault();

                let formData = new FormData(this);

                $.ajax({
                    url: "{{ url('joki/master-joki') }}",
                    method: "POST",
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        $('#modalJoki').modal('hide');
                        table.ajax.reload();
                        Swal.fire('Sukses', res.message, 'success');
                    },
                    error: function(xhr) {
                        let errorMsg = 'Cek kembali inputan';
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            errorMsg = Object.values(xhr.responseJSON.errors).join('\n');
                        }
                        Swal.fire('Gagal', errorMsg, 'error');
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');

                $.get("{{ url('joki/master-joki') }}" + "/" + id + "/edit", function(res) {
                    $('#formJoki')[0].reset();
                    $('[name=id]').val(res.id);
                    $('[name=mode_form]').val('Edit');

                    $('#selectGame').val(res.game_id);
                    $('[name=judul]').val(res.judul);
                    $('[name=harga]').val(res.harga);
                    $('[name=estimasi_waktu]').val(res.estimasi_waktu);
                    $('[name=package_requirement]').val(res.package_requirement);
                    $('[name=package_target]').val(res.package_target);
                    $('[name=status]').val(res.status);
                    $('[name=deskripsi]').val(res.deskripsi);

                    if (res.is_active) $('#switchActive').prop('checked', true);
                    else $('#switchActive').prop('checked', false);

                    // Handle preview gambar jika ada
                    if (res.image) {
                        currentImagePath = res.image;
                        $('#previewImg').attr('src', res.image_url);
                        $('#imagePreview').show();
                    } else {
                        $('#imagePreview').hide();
                    }

                    $('#modalJoki').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Data akan dihapus permanen termasuk gambarnya!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('joki/master-joki') }}/" + id,
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                _method: 'DELETE'
                            },
                            success: function(res) {
                                table.ajax.reload();
                                Swal.fire('Terhapus!', 'Data berhasil dihapus.',
                                    'success');
                            },
                            error: function() {
                                Swal.fire('Gagal!', 'Data gagal dihapus.', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
