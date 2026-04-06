@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Styling agar select2 pas di modal */
        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            border-radius: 0.375rem;
            border: 1px solid #ced4da;
        }

        /* CSS tambahan untuk lebar kolom spesifik jika perlu */
        #akun-game-table td {
            white-space: nowrap;
            /* Agar teks tidak turun ke bawah */
        }

        /* Styling untuk preview gambar */
        .image-preview {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }
    </style>
@endpush

@section('btnTambah')
    @can('create jual/my-account')
        <div class="card-toolbar">
            <button class="btn btn-sm fw-bold btn-primary mb-4" id="btnTambah">
                <i class="fas fa-plus"></i> Tambah Akun
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <table class="table table-bordered align-middle" id="akun-game-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Judul</th> <!-- TAMBAHKAN INI -->

                        <th>Kode Akun</th>
                        <th>Profile</th>
                        <th>Game</th>
                        <th>Tipe Akun</th>
                        <th>Server</th>
                        <th>Characters</th>
                        <th>Rate</th>
                        <th>Email</th>
                        <th>Pass Akun</th>
                        <th>Pass Email</th>
                        <th>Level</th>
                        <th>Gender</th>
                        <th>Harga Beli</th>
                        <th>Harga Jual</th>
                        <th>Tgl Beli</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                        <th>Catatan</th>
                        <th>Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalAkunGame" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form id="formAkunGame" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id">
                <input type="hidden" name="mode_form" value="Tambah">
                <input type="hidden" name="delete_image" id="deleteImageFlag" value="0">

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Form Akun Game</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row">
                            {{-- Upload Gambar --}}
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Gambar Akun</label>
                                <input type="file" name="image" class="form-control" accept="image/*" id="inputImage">
                                <div id="previewImage" class="mt-2" style="display: none;">
                                    <img src="" id="imagePreview"
                                        style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px;">
                                    <br>
                                    <button type="button" class="btn btn-sm btn-danger mt-2" id="btnDeleteImage"
                                        style="display: none;">
                                        <i class="fas fa-trash"></i> Hapus Gambar
                                    </button>
                                </div>
                            </div>
                            {{-- TAMBAHKAN FIELD JUDUL DI SINI --}}
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Judul Akun</label>
                                <input type="text" name="judul" class="form-control"
                                    placeholder="Masukkan judul akun..." maxlength="255">
                                <small class="text-muted">Contoh: Akun Premium Genshin Impact AR55</small>
                            </div>
                            {{-- Baris 1: Game & Profile --}}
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
                                <select name="simpan_id" class="form-control">
                                    <option value="">-- Pilih Profile --</option>
                                    @foreach ($profiles as $p)
                                        <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Baris 2: Tipe Akun, Server & Gender --}}
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Jenis Akun</label>
                                <select name="kategori_akun_id" id="selectTipeAkun" class="form-control">
                                    <option value="">-- Pilih Game Dulu --</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Server</label>
                                <select name="server_id" id="selectServer" class="form-control">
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

                            {{-- Baris 3: Character (Multi Select) --}}
                            <div class="col-md-12 mb-3">
                                <label class="form-label">Characters</label>
                                <select name="character_ids[]" id="selectCharacter" class="form-control select2"
                                    multiple="multiple">
                                </select>
                            </div>

                            {{-- Baris 4: Login Info --}}
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Password Akun</label>
                                <input type="text" name="password" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Password Email</label>
                                <input type="text" name="email_password" class="form-control">
                            </div>

                            {{-- Baris 5: Harga, Status, Level, Tanggal --}}
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Harga Beli</label>
                                <input type="number" name="harga_beli" class="form-control" value="0">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Harga Jual</label>
                                <input type="number" name="harga_jual" class="form-control" value="0" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="ready">Ready</option>
                                    <option value="pending">Pending</option>
                                    <option value="sold">Sold</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Level</label>
                                <input type="text" name="level" class="form-control">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Tanggal Beli</label>
                                <input type="date" name="tanggal_beli" class="form-control">
                            </div>

                            {{-- Baris 6: Lain-lain --}}
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Deskripsi</label>
                                <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Catatan</label>
                                <textarea name="catatan" class="form-control" rows="2"></textarea>
                            </div>

                            {{-- Switches --}}
                            <div class="col-md-6">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_rated" value="1"
                                        id="switchRate">
                                    <label class="form-check-label" for="switchRate">Rate ON</label>
                                </div>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let table;

        $(function() {
            // Init Select2
            $('.select2').select2({
                placeholder: "Pilih Character",
                dropdownParent: $('#modalAkunGame')
            });

            // Preview gambar saat pilih file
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

            // Hapus gambar saat edit
            $('#btnDeleteImage').on('click', function() {
                $('#imagePreview').attr('src', '');
                $('#previewImage').hide();
                $('#inputImage').val('');
                $('#deleteImageFlag').val('1');
                currentImageUrl = '';
            });

            // Initialize DataTable
            table = $('#akun-game-table').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                ajax: "{{ url('jual/my-account') }}",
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
                    { // ✅ TAMBAHKAN INI - Kolom Judul
                        data: 'judul_display',
                        name: 'judul',
                        orderable: true,
                        searchable: true
                    },
                    {
                        data: 'unique_code_display',
                        orderable: false
                    },
                    {
                        data: 'profile',
                        name: 'simpan.name'
                    },
                    {
                        data: 'game',
                        name: 'game.name'
                    },
                    {
                        data: 'tipe_akun',
                        name: 'kategoriAkun.nama_tipe'
                    },
                    {
                        data: 'server_name',
                        name: 'server.name'
                    },
                    {
                        data: 'characters_list',
                        orderable: false
                    },
                    {
                        data: 'rate',
                        orderable: false
                    },
                    {
                        data: 'email_display',
                        name: 'email'
                    },
                    {
                        data: 'password_display',
                        name: 'password'
                    },
                    {
                        data: 'email_password_display',
                        name: 'email_password'
                    },
                    {
                        data: 'level_display',
                        name: 'level'
                    },
                    {
                        data: 'gender_display',
                        name: 'gender'
                    },
                    {
                        data: 'harga_beli_format',
                        name: 'harga_beli'
                    },
                    {
                        data: 'harga_jual_format',
                        name: 'harga_jual'
                    },
                    {
                        data: 'tanggal_beli_display',
                        name: 'tanggal_beli'
                    },
                    {
                        data: 'status_display',
                        orderable: false
                    },
                    {
                        data: 'deskripsi_display',
                        name: 'deskripsi'
                    },
                    {
                        data: 'catatan_display',
                        name: 'catatan'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            let currentImageUrl = '';

            // SAAT PILIH GAME (LOAD DATA BERJENJANG)
            $('#selectGame').on('change', function() {
                let gameId = $(this).val();

                $('#selectTipeAkun').html('<option value="">Loading...</option>');
                $('#selectServer').html('<option value="">Loading...</option>');
                $('#selectCharacter').html('<option value="">Loading...</option>').val(null).trigger(
                    'change');

                if (gameId) {
                    $.get("{{ url('jual/my-account/get-details') }}/" + gameId, function(res) {
                        let tipeHtml = '<option value="">-- Pilih Tipe --</option>';
                        $.each(res.types, function(i, v) {
                            tipeHtml += '<option value="' + v.id + '">' + v.nama_tipe +
                                '</option>';
                        });
                        $('#selectTipeAkun').html(tipeHtml);

                        let serverHtml = '<option value="">-- Pilih Server --</option>';
                        $.each(res.servers, function(i, v) {
                            serverHtml += '<option value="' + v.id + '">' + v.name +
                                '</option>';
                        });
                        $('#selectServer').html(serverHtml);

                        $('#selectCharacter').empty();
                        $.each(res.characters, function(i, v) {
                            let newOption = new Option(v.name + ' (' + v.rarity + '★)', v
                                .id, false, false);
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

            // TOMBOL TAMBAH
            $('#btnTambah').on('click', function() {
                $('#formAkunGame')[0].reset();
                $('[name=id]').val('');
                $('[name=mode_form]').val('Tambah');
                $('[name=judul]').val(''); // ✅ TAMBAHKAN INI

                $('#selectGame').val('').trigger('change');
                $('#selectTipeAkun').html('<option value="">-- Pilih Game Dulu --</option>');
                $('#selectServer').html('<option value="">-- Pilih Game Dulu --</option>');
                $('#selectCharacter').val(null).trigger('change');
                $('#previewImage').hide();
                $('#inputImage').val('');
                $('#deleteImageFlag').val('0');
                currentImageUrl = '';
                $('#modalAkunGame').modal('show');
            });

            // SIMPAN (Menggunakan FormData untuk upload file)
            $('#formAkunGame').on('submit', function(e) {
                e.preventDefault();

                let formData = new FormData(this);

                $.ajax({
                    url: "{{ url('jual/my-account') }}",
                    method: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        $('#modalAkunGame').modal('hide');
                        table.ajax.reload();
                        Swal.fire('Sukses', res.message, 'success');
                    },
                    error: function(xhr) {
                        let msg = 'Cek kembali inputan';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Gagal', msg, 'error');
                    }
                });
            });

            // EDIT
            $(document).on('click', '.edit', function() {
                let id = $(this).data('id');
                $.get("{{ url('jual/my-account') }}" + "/" + id + "/edit", function(res) {
                    $('#formAkunGame')[0].reset();
                    $('[name=id]').val(res.id);
                    $('[name=mode_form]').val('Edit');
                    $('#deleteImageFlag').val('0');

                    $('#selectGame').val(res.game_id).trigger('change');

                    setTimeout(function() {
                        $('#selectTipeAkun').val(res.kategori_akun_id);
                        $('#selectServer').val(res.server_id);
                        $('[name=judul]').val(res.judul); // TAMBAHKAN INI

                        $('[name=gender]').val(res.gender);

                        let charIds = res.characters.map(c => c.id);
                        $('#selectCharacter').val(charIds).trigger('change');

                        $('[name=simpan_id]').val(res.simpan_id);
                        $('[name=email]').val(res.email);
                        $('[name=password]').val(res.password);
                        $('[name=email_password]').val(res.email_password);
                        $('[name=harga_beli]').val(res.harga_beli);
                        $('[name=harga_jual]').val(res.harga_jual);
                        $('[name=level]').val(res.level);
                        $('[name=tanggal_beli]').val(res.tanggal_beli);
                        $('[name=deskripsi]').val(res.deskripsi);
                        $('[name=catatan]').val(res.catatan);
                        $('[name=status]').val(res.status);

                        if (res.is_rated) $('#switchRate').prop('checked', true);
                        else $('#switchRate').prop('checked', false);
                        if (res.is_active) $('#switchActive').prop('checked', true);
                        else $('#switchActive').prop('checked', false);

                        // Handle gambar saat edit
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

                    $('#modalAkunGame').modal('show');
                });
            });

            // TOMBOL TERJUAL
            $(document).on('click', '.sold', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Tandai akun ini sebagai Terjual?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Terjual!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('jual/my-account/sold') }}/" + id,
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(res) {
                                table.ajax.reload();
                                Swal.fire('Sukses', res.message, 'success');
                            },
                            error: function(xhr) {
                                Swal.fire('Error', 'Terjadi kesalahan', 'error');
                            }
                        });
                    }
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Konfirmasi',
                    text: 'Hapus akun ini permanen?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'Ya, Hapus!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('jual/my-account') }}/" + id,
                            method: "POST",
                            data: {
                                _token: "{{ csrf_token() }}",
                                _method: 'DELETE'
                            },
                            success: function(res) {
                                table.ajax.reload();
                                Swal.fire('Sukses', res.message, 'success');
                            },
                            error: function(xhr) {
                                Swal.fire('Error', 'Terjadi kesalahan', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
