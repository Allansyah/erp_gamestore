@extends('layouts.main')

@push('css')
    <link href="{{ url('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
        }
        .image-preview {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }
        .font-mono {
            font-family: monospace;
        }
    </style>
@endpush

@section('btnTambah')
    @can('create jual/my-account')
        <div class="card-toolbar">
            <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalAkunGame" id="btnTambah">
                <i class="fas fa-plus"></i> Tambah Akun
            </a>
        </div>
    @endcan
@endsection

@section('content')
<div class="card-body">
    <div class="row mb-4">
        <div class="col-md-3">
            <label for="filterGame" class="form-label">Filter Game</label>
            <select id="filterGame" class="form-select">
                <option value="">Semua Game</option>
                @foreach ($games as $game)
                    <option value="{{ $game->id }}">{{ $game->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="filterStatus" class="form-label">Filter Status</label>
            <select id="filterStatus" class="form-select">
                <option value="">Semua Status</option>
                <option value="ready">Ready</option>
                <option value="pending">Pending</option>
                <option value="sold">Sold</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button id="resetFilter" class="btn btn-secondary">Reset Filter</button>
        </div>
    </div>
</div>
    <div class="card card-docs flex-row-fluid mb-2">
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <div class="table-responsive">
                <table id="akun-game-table" class="table align-middle table-row-bordered fs-6 gy-5">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Gambar</th>
                            <th>Judul</th>
                            <th>Kode Akun</th>
                            <th>Game</th>
                            <th>Harga Jual</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    {{-- MODAL FORM (TAMBAH / EDIT) --}}
    <div class="modal fade" id="modalAkunGame" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="modelHeadingAkun">Tambah Akun Game</h3>
                    <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                        <span class="svg-icon svg-icon-1">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1" transform="rotate(-45 6 17.3137)" fill="currentColor"/>
                                <rect x="7.41422" y="6" width="16" height="2" rx="1" transform="rotate(45 7.41422 6)" fill="currentColor"/>
                            </svg>
                        </span>
                    </div>
                </div>
                <div class="modal-body">
                    <form id="formAkunGame" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="mode_form" id="mode_form" value="Tambah">
                        <input type="hidden" name="id" id="id_akun">
                        <input type="hidden" name="delete_image" id="deleteImageFlag" value="0">

                        <div class="row">
                            <!-- Gambar -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Gambar Akun</label>
                                <input type="file" name="image" class="form-control" accept="image/*" id="inputImage">
                                <div id="previewImage" class="mt-2" style="display: none;">
                                    <img src="" id="imagePreview" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                                    <br>
                                    <button type="button" class="btn btn-sm btn-danger mt-2" id="btnDeleteImage" style="display: none;">
                                        <i class="fas fa-trash"></i> Hapus Gambar
                                    </button>
                                </div>
                            </div>

                            <!-- Judul -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label required">Judul Akun</label>
                                <input type="text" name="judul" id="judul" class="form-control" maxlength="255" required>
                            </div>

                            <!-- Game & Profile -->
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
                                <label class="form-label">Profile Chrome</label>
                                <select name="simpan_id" id="selectProfile" class="form-control">
                                    <option value="">-- Pilih Profile --</option>
                                    @foreach ($profiles as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Tipe Akun, Server, Gender -->
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Jenis Akun</label>
                                <select name="kategori_akun_id" id="selectTipeAkun" class="form-control" required>
                                    <option value="">-- Pilih Game Dulu --</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Server</label>
                                <select name="server_id" id="selectServer" class="form-control" required>
                                    <option value="">-- Pilih Game Dulu --</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" id="selectGender" class="form-control">
                                    <option value="">-- Pilih Gender --</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>

                            <!-- Characters -->
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Characters</label>
                                <select name="character_ids[]" id="selectCharacter" class="form-control select2" multiple="multiple"></select>
                            </div>

                            <!-- Login Info -->
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Email</label>
                                <input type="email" name="email" id="email" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Password Akun</label>
                                <input type="text" name="password" id="password" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label required">Password Email</label>
                                <input type="text" name="email_password" id="email_password" class="form-control" required>
                            </div>

                            <!-- Harga -->
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Harga Beli</label>
                                <input type="number" name="harga_beli" id="harga_beli" class="form-control" value="0">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label required">Harga Jual</label>
                                <input type="number" name="harga_jual" id="harga_jual" class="form-control" value="0" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label required">Status</label>
                                <select name="status" id="status" class="form-control" required>
                                    <option value="ready">Ready</option>
                                    <option value="pending">Pending</option>
                                    <option value="sold">Sold</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Level</label>
                                <input type="text" name="level" id="level" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Beli</label>
                                <input type="date" name="tanggal_beli" id="tanggal_beli" class="form-control">
                            </div>

                            <!-- Deskripsi & Catatan -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" id="deskripsi" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Catatan</label>
                                <textarea name="catatan" id="catatan" class="form-control" rows="2"></textarea>
                            </div>

                            <!-- Switches -->
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_rated" value="1" id="switchRate">
                                    <label class="form-check-label" for="switchRate">Rate ON</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="switchActive" checked>
                                    <label class="form-check-label" for="switchActive">Aktif</label>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="saveBtn">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DETAIL (READ-ONLY, SAMA LETAKNYA DENGAN FORM) --}}
<div class="modal fade" id="modalDetailAkun" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modelHeadingDetail">Detail Akun Game</h3>
                <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                    <span class="svg-icon svg-icon-1">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1" transform="rotate(-45 6 17.3137)" fill="currentColor"/>
                            <rect x="7.41422" y="6" width="16" height="2" rx="1" transform="rotate(45 7.41422 6)" fill="currentColor"/>
                        </svg>
                    </span>
                </div>
            </div>
            <div class="modal-body">
                <form id="formDetailAkun" class="form-horizontal">
                    <div class="row">
                        <!-- Gambar -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Gambar Akun</label>
                            <div>
                                <img src="" id="detailImage" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                            </div>
                        </div>

                        <!-- Judul -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Judul Akun</label>
                            <input type="text" class="form-control" id="detailJudul" readonly>
                        </div>

                        <!-- Game & Profile -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Game</label>
                            <input type="text" class="form-control" id="detailGame" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Profile Chrome</label>
                            <input type="text" class="form-control" id="detailProfile" readonly>
                        </div>

                        <!-- Tipe Akun, Server, Gender -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jenis Akun</label>
                            <input type="text" class="form-control" id="detailTipeAkun" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Server</label>
                            <input type="text" class="form-control" id="detailServer" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Gender</label>
                            <input type="text" class="form-control" id="detailGender" readonly>
                        </div>

                        <!-- Characters -->
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Characters</label>
                            <input type="text" class="form-control" id="detailCharacters" readonly>
                        </div>

                        <!-- Login Info -->
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="detailEmail" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Password Akun</label>
                            <input type="text" class="form-control" id="detailPassword" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Password Email</label>
                            <input type="text" class="form-control" id="detailEmailPassword" readonly>
                        </div>

                        <!-- Harga -->
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Harga Beli</label>
                            <input type="text" class="form-control" id="detailHargaBeli" readonly>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Harga Jual</label>
                            <input type="text" class="form-control" id="detailHargaJual" readonly>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Status</label>
                            <input type="text" class="form-control" id="detailStatus" readonly>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Level</label>
                            <input type="text" class="form-control" id="detailLevel" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tanggal Beli</label>
                            <input type="text" class="form-control" id="detailTglBeli" readonly>
                        </div>

                        <!-- Deskripsi & Catatan -->
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="detailDeskripsi" rows="2" readonly></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Catatan</label>
                            <textarea class="form-control" id="detailCatatan" rows="2" readonly></textarea>
                        </div>

                        <!-- Switches (tampilkan sebagai status ON/OFF) -->
                        <div class="col-md-6">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="detailRate" disabled>
                                <label class="form-check-label" for="detailRate">Rate ON</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="detailActive" disabled>
                                <label class="form-check-label" for="detailActive">Aktif</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
    <script src="{{ url('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ url('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function() {
            // Inisialisasi Select2 di dalam modal
            $('.select2').select2({
                placeholder: "Pilih Character",
                dropdownParent: $('#modalAkunGame')
            });

            // Preview gambar
            $('#inputImage').on('change', function(e) {
                let file = e.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#imagePreview').attr('src', e.target.result);
                        $('#previewImage').show();
                        $('#btnDeleteImage').hide();
                        $('#deleteImageFlag').val('0');
                    }
                    reader.readAsDataURL(file);
                } else {
                    if (currentImageUrl) {
                        $('#imagePreview').attr('src', currentImageUrl);
                        $('#previewImage').show();
                        $('#btnDeleteImage').show();
                    } else {
                        $('#previewImage').hide();
                    }
                }
            });

            $('#btnDeleteImage').on('click', function() {
                $('#imagePreview').attr('src', '');
                $('#previewImage').hide();
                $('#inputImage').val('');
                $('#deleteImageFlag').val('1');
                currentImageUrl = '';
            });

            window.LaravelDataTables = window.LaravelDataTables || {};
            window.LaravelDataTables["akun-game-table"] = $("#akun-game-table").DataTable({
                serverSide: true,
                processing: true,
                language: {
                    paginate: {
                        previous: '<span class="fas fa-angle-double-left"></span>',
                        next: '<span class="fas fa-angle-double-right"></span>'
                    }
                },
                lengthMenu: [[5, 10, 15, 25, -1], [5, 10, 15, 25, "All"]],
                ajax: {
                    url: "{{ url('jual/my-account') }}",
                    type: "GET",
                    data: function(data) {
                        // Hapus parameter yang tidak perlu (seperti di role)
                        for (var i = 0, len = data.columns.length; i < len; i++) {
                            if (!data.columns[i].search.value) delete data.columns[i].search;
                            if (data.columns[i].searchable === true) delete data.columns[i].searchable;
                            if (data.columns[i].orderable === true) delete data.columns[i].orderable;
                            if (data.columns[i].data === data.columns[i].name) delete data.columns[i].name;
                        }
                        delete data.search.regex;

                        // Tambahkan filter
                        data.game_id = $('#filterGame').val();
                        data.status = $('#filterStatus').val();
                    }
                },
                columns: [
                    { data: "DT_RowIndex", name: "DT_RowIndex", title: "No", orderable: false, searchable: false, className: "text-center" },
                    { data: "image_display", name: "image_display", title: "Gambar", orderable: false, searchable: false, className: "text-center" },
                    { data: "judul_display", name: "judul", title: "Judul", orderable: true, searchable: true },
                    { data: "unique_code_display", name: "unique_code", title: "Kode Akun", orderable: true, searchable: true },
                    { data: "game", name: "game.name", title: "Game", orderable: true, searchable: true },
                    { data: "harga_jual_format", name: "harga_jual", title: "Harga Jual", orderable: true, searchable: false },
                    { data: "status_display", name: "status_display", title: "Status", orderable: false, searchable: false },
                    { data: "action", name: "action", title: "Aksi", orderable: false, searchable: false, width: 100, className: "text-center" }
                ],
                searchDelay: 1000,
                order: [[2, "desc"]],
                select: { style: "single" },
                scrollX: true
            });

            // Event filter
            $('#filterGame, #filterStatus').on('change', function() {
                $('#akun-game-table').DataTable().ajax.reload();
            });

            $('#resetFilter').on('click', function() {
                $('#filterGame').val('');
                $('#filterStatus').val('');
                $('#akun-game-table').DataTable().ajax.reload();
            });

            let currentImageUrl = '';

            // Load cascade saat pilih game
            $('#selectGame').on('change', function() {
                let gameId = $(this).val();
                $('#selectTipeAkun').html('<option value="">Loading...</option>');
                $('#selectServer').html('<option value="">Loading...</option>');
                $('#selectCharacter').empty().trigger('change');

                if (gameId) {
                    $.get("{{ url('jual/my-account/get-details') }}/" + gameId, function(res) {
                        let tipeHtml = '<option value="">-- Pilih Tipe --</option>';
                        $.each(res.types, function(i, v) {
                            tipeHtml += '<option value="' + v.id + '">' + v.nama_tipe + '</option>';
                        });
                        $('#selectTipeAkun').html(tipeHtml);

                        let serverHtml = '<option value="">-- Pilih Server --</option>';
                        $.each(res.servers, function(i, v) {
                            serverHtml += '<option value="' + v.id + '">' + v.name + '</option>';
                        });
                        $('#selectServer').html(serverHtml);

                        $.each(res.characters, function(i, v) {
                            let newOption = new Option(v.name + ' (' + v.rarity + '★)', v.id, false, false);
                            $('#selectCharacter').append(newOption);
                        });
                        $('#selectCharacter').trigger('change');
                    });
                } else {
                    $('#selectTipeAkun').html('<option value="">-- Pilih Game Dulu --</option>');
                    $('#selectServer').html('<option value="">-- Pilih Game Dulu --</option>');
                    $('#selectCharacter').html('<option value="">-- Pilih Game Dulu --</option>');
                }
            });

            // Tombol Tambah
            $('#btnTambah').on('click', function() {
                $('#formAkunGame')[0].reset();
                $('#mode_form').val('Tambah');
                $('#id_akun').val('');
                $('#selectGame').val('').trigger('change');
                $('#selectTipeAkun').html('<option value="">-- Pilih Game Dulu --</option>');
                $('#selectServer').html('<option value="">-- Pilih Game Dulu --</option>');
                $('#selectCharacter').val(null).trigger('change');
                $('#previewImage').hide();
                $('#inputImage').val('');
                $('#deleteImageFlag').val('0');
                currentImageUrl = '';
                $('#modelHeadingAkun').text('Tambah Akun Game');
                $('#modalAkunGame').modal('show');
            });

            // Simpan data
            $('#saveBtn').on('click', function() {
                let is_error = false;
                if ($('#selectGame').val() === '' || $('#selectGame').val() === null) {
                    is_error = true;
                    toastr.error('Game harus dipilih');
                }
                if ($('#judul').val() === '' || $('#judul').val() === null) {
                    is_error = true;
                    toastr.error('Judul tidak boleh kosong');
                }
                if ($('#email').val() === '' || $('#email').val() === null) {
                    is_error = true;
                    toastr.error('Email tidak boleh kosong');
                }
                if ($('#password').val() === '' || $('#password').val() === null) {
                    is_error = true;
                    toastr.error('Password Akun tidak boleh kosong');
                }
                if ($('#email_password').val() === '' || $('#email_password').val() === null) {
                    is_error = true;
                    toastr.error('Password Email tidak boleh kosong');
                }
                if ($('#harga_jual').val() === '' || $('#harga_jual').val() === null) {
                    is_error = true;
                    toastr.error('Harga Jual tidak boleh kosong');
                }

                if (!is_error) {
                    let formData = new FormData($('#formAkunGame')[0]);
                    $.ajax({
                        url: "{{ url('jual/my-account') }}",
                        method: "POST",
                        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(res) {
                            if (res.success === true) {
                                toastr.success(res.message);
                                $('#modalAkunGame').modal('hide');
                                $('#akun-game-table').DataTable().ajax.reload();
                            } else {
                                toastr.error(res.message);
                            }
                        },
                        error: function(xhr) {
                            let msg = xhr.responseJSON?.message || 'Terjadi kesalahan';
                            toastr.error(msg);
                        }
                    });
                }
            });

            // Edit
            $('body').on('click', '.edit', function() {
                let id = $(this).data('id');
                $.get("{{ url('jual/my-account') }}/" + id + "/edit", function(res) {
                    $('#formAkunGame')[0].reset();
                    $('#mode_form').val('Edit');
                    $('#id_akun').val(res.id);
                    $('#deleteImageFlag').val('0');
                    $('#selectGame').val(res.game_id).trigger('change');
                    setTimeout(function() {
                        $('#selectTipeAkun').val(res.kategori_akun_id);
                        $('#selectServer').val(res.server_id);
                        $('#judul').val(res.judul);
                        $('#selectGender').val(res.gender);
                        let charIds = res.characters.map(c => c.id);
                        $('#selectCharacter').val(charIds).trigger('change');
                        $('#selectProfile').val(res.simpan_id);
                        $('#email').val(res.email);
                        $('#password').val(res.password);
                        $('#email_password').val(res.email_password);
                        $('#harga_beli').val(res.harga_beli);
                        $('#harga_jual').val(res.harga_jual);
                        $('#level').val(res.level);
                        $('#tanggal_beli').val(res.tanggal_beli);
                        $('#deskripsi').val(res.deskripsi);
                        $('#catatan').val(res.catatan);
                        $('#status').val(res.status);
                        $('#switchRate').prop('checked', !!res.is_rated);
                        $('#switchActive').prop('checked', !!res.is_active);
                        if (res.image_url) {
                            currentImageUrl = res.image_url;
                            $('#imagePreview').attr('src', res.image_url);
                            $('#previewImage').show();
                            $('#btnDeleteImage').show();
                        } else {
                            currentImageUrl = '';
                            $('#previewImage').hide();
                            $('#btnDeleteImage').hide();
                        }
                        $('#inputImage').val('');
                    }, 500);
                    $('#modelHeadingAkun').text('Edit Akun Game');
                    $('#modalAkunGame').modal('show');
                });
            });

            // Detail - tampilkan data dalam modal read-only
$('body').on('click', '.detail', function() {
    let id = $(this).data('id');
    $.get("{{ url('jual/my-account') }}/" + id, function(res) {
        // Set gambar
        if (res.image_url) {
            $('#detailImage').attr('src', res.image_url);
        } else {
            $('#detailImage').attr('src', '');
        }

        // Set nilai field
        $('#detailJudul').val(res.judul || '-');
        $('#detailGame').val(res.game?.name || '-');
        $('#detailProfile').val(res.simpan?.name || '-');
        $('#detailTipeAkun').val(res.kategori_akun?.nama_tipe || '-');
        $('#detailServer').val(res.server?.name || '-');
        $('#detailGender').val(res.gender === 'male' ? 'Male' : (res.gender === 'female' ? 'Female' : '-'));
        
        let chars = res.characters?.map(c => c.name + ' (' + c.rarity + '★)').join(', ') || '-';
        $('#detailCharacters').val(chars);
        
        $('#detailEmail').val(res.email || '-');
        $('#detailPassword').val(res.password || '-');
        $('#detailEmailPassword').val(res.email_password || '-');
        $('#detailHargaBeli').val(formatRupiah(res.harga_beli));
        $('#detailHargaJual').val(formatRupiah(res.harga_jual));
        $('#detailStatus').val(res.status ? res.status.charAt(0).toUpperCase() + res.status.slice(1) : '-');
        $('#detailLevel').val(res.level || '-');
        $('#detailTglBeli').val(res.tanggal_beli || '-');
        $('#detailDeskripsi').val(res.deskripsi || '-');
        $('#detailCatatan').val(res.catatan || '-');
        
        // Switches
        $('#detailRate').prop('checked', !!res.is_rated);
        $('#detailActive').prop('checked', !!res.is_active);
        
        // Tampilkan modal
        $('#modalDetailAkun').modal('show');
    });
});

            // Terjual
            $('body').on('click', '.sold', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Tandai akun ini sebagai Terjual?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#da0011',
                    confirmButtonText: 'Ya, Terjual!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('jual/my-account/sold') }}/" + id,
                            method: "POST",
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            success: function(res) {
                                if (res.success === true) {
                                    toastr.success(res.message);
                                    $('#akun-game-table').DataTable().ajax.reload();
                                } else {
                                    toastr.error(res.message);
                                }
                            },
                            error: function() { toastr.error('Terjadi kesalahan'); }
                        });
                    }
                });
            });

            // Hapus
            $('body').on('click', '.delete', function() {
                let id = $(this).data('id');
                let judul = $(this).data('judul') || 'Akun ini';
                Swal.fire({
                    title: 'Apakah Kamu Yakin?',
                    text: "ingin menghapus akun " + judul,
                    icon: 'warning',
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Ya, Hapus!',
                    confirmButtonColor: '#2e4aff',
                    cancelButtonColor: '#da0011'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('jual/my-account') }}/" + id,
                            method: "DELETE",
                            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                            success: function(res) {
                                if (res.success === true) {
                                    toastr.success(res.message);
                                    $('#akun-game-table').DataTable().ajax.reload();
                                } else {
                                    toastr.warning(res.message);
                                }
                            },
                            error: function() { toastr.error('Terjadi kesalahan'); }
                        });
                    }
                });
            });

            function formatRupiah(angka) {
                if (!angka) return 'Rp0';
                return 'Rp' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }
        });
    </script>
@endpush