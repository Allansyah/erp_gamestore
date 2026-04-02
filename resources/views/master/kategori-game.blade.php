@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
    <style>
        /* CSS untuk preview gambar */
        .img-preview-container {
            margin-top: 10px;
            display: none;
        }

        .img-preview-container img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border: 2px solid #ccc;
            border-radius: 8px;
        }
    </style>
@endpush

{{-- BUTTON TAMBAH --}}
@section('btnTambah')
    @can('create game/kategori-game')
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
            <table class="table table-bordered align-middle" id="kategori-table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th width="80">Gambar</th> <!-- KOLOM BARU -->
                        <th>Nama</th>
                        <th>Code</th>
                        <th>Deskripsi</th>
                        <th width="100">Status</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalKategori" tabindex="-1">
        <div class="modal-dialog modal-md">
            <!-- TAMBAHKAN enctype="multipart/form-data" -->
            <form id="formKategori" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id_kategori">
                <input type="hidden" name="mode_form" value="Tambah">
                <input type="hidden" name="delete_image_flag" value="0"> <!-- Flag hapus gambar -->

                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Kategori Game</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <!-- ===== INPUT GAMBAR BARU ===== -->
                        <div class="mb-3 border p-3 rounded bg-light">
                            <label class="form-label fw-bold">Gambar Icon Game</label>

                            <!-- CSS inline dipakai untuk memastikan input file tidak tersembunyi oleh template -->
                            <input type="file" name="image" class="form-control" id="inputGambar" accept="image/*"
                                style="display: block !important; height: auto !important; opacity: 1 !important; position: relative !important;">

                            <div class="img-preview-container" id="previewContainer">
                                <img src="" id="imgPreview">
                                <br>
                                <button type="button" class="btn btn-sm btn-danger mt-2" id="btnHapusGambar"
                                    style="display:none;">
                                    <i class="fas fa-trash me-1"></i> Hapus Gambar Ini
                                </button>
                            </div>
                        </div>
                        <!-- ===== END INPUT GAMBAR ===== -->

                        <div class="mb-3">
                            <label class="form-label required">Nama</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label required">Code</label>
                            <input type="text" name="code" class="form-control" readonly required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="4"></textarea>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="toggle" value="1">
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
        let currentImageUrl = ''; // Untuk menyimpan url gambar lama saat edit

        $(function() {

            table = $('#kategori-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('/game/kategori-game') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'image', // KOLOM BARU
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
                $('#formKategori')[0].reset();
                $('[name=mode_form]').val('Tambah');
                $('[name=id_kategori]').val('');
                $('[name=delete_image_flag]').val('0');

                // Reset Preview Gambar
                $('#previewContainer').hide();
                $('#imgPreview').attr('src', '');
                $('#btnHapusGambar').hide();
                currentImageUrl = '';

                $('#modalKategori').modal('show');
            });

            // AUTO GENERATE CODE: 2 HURUF DEPAN + 1 HURUF BELAKANG
            $('[name=nama]').on('keyup', function() {
                let namaVal = $(this).val().trim();
                let code = '';

                if (namaVal.length >= 3) {
                    let depan = namaVal.substring(0, 2);
                    let belakang = namaVal.slice(-1);
                    code = (depan + belakang).toUpperCase();
                } else {
                    code = namaVal.toUpperCase();
                }

                $('[name=code]').val(code);
            });

            // PREVIEW GAMBAR SAAT PILIH FILE
            $('#inputGambar').on('change', function(e) {
                let file = e.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#imgPreview').attr('src', e.target.result);
                        $('#previewContainer').show();
                        $('#btnHapusGambar').hide(); // Sembunyikan tombol hapus gambar lama
                        $('[name=delete_image_flag]').val('0'); // Reset flag hapus
                    }
                    reader.readAsDataURL(file);
                } else {
                    // Jika user membatalkan pilihan file, kembalikan gambar lama (jika ada)
                    if (currentImageUrl) {
                        $('#imgPreview').attr('src', currentImageUrl);
                        $('#previewContainer').show();
                        $('#btnHapusGambar').show();
                    } else {
                        $('#previewContainer').hide();
                    }
                }
            });

            // TOMBOL HAPUS GAMBAR (SAAT EDIT)
            $('#btnHapusGambar').on('click', function() {
                $('#imgPreview').attr('src', '');
                $('#previewContainer').hide();
                $('#inputGambar').val(''); // Kosongkan input file
                $('[name=delete_image_flag]').val('1'); // Set flag untuk menghapus di server
            });

            // SIMPAN (Menggunakan FormData agar file bisa terkirim)
            $('#formKategori').on('submit', function(e) {
                e.preventDefault();

                let formData = new FormData(this); // Wajib pakai FormData untuk upload file

                $.ajax({
                    url: "{{ url('/game/kategori-game') }}",
                    method: "POST",
                    data: formData,
                    contentType: false, // WAJIB agar boundary FormData tidak di-overwrite
                    processData: false, // WAJIB agar jQuery tidak mengubah FormData jadi string
                    success: function(res) {
                        $('#modalKategori').modal('hide');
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

                $.get("{{ url('/game/kategori-game') }}/" + id + "/edit", function(res) {
                    $('[name=id_kategori]').val(res.id);
                    $('[name=nama]').val(res.name);
                    $('[name=code]').val(res.code);
                    $('[name=deskripsi]').val(res.description);
                    $('[name=toggle]').prop('checked', res.is_active == 1);
                    $('[name=mode_form]').val('Ubah');
                    $('[name=delete_image_flag]').val('0');

                    // Handle Gambar saat Edit
                    currentImageUrl = res.image_url;
                    if (res.image) {
                        $('#imgPreview').attr('src', res.image_url);
                        $('#previewContainer').show();
                        $('#btnHapusGambar').show(); // Tampilkan tombol hapus gambar lama
                    } else {
                        $('#imgPreview').attr('src', '');
                        $('#previewContainer').hide();
                        $('#btnHapusGambar').hide();
                    }
                    $('#inputGambar').val(''); // Kosongkan input file

                    $('#modalKategori').modal('show');
                });
            });

            // DELETE
            $(document).on('click', '.delete', function() {
                if (!confirm('Hapus kategori ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('/game/kategori-game') }}/" + id,
                    method: "POST", // Diganti POST karena mengirim _method DELETE
                    data: {
                        _token: "{{ csrf_token() }}",
                        _method: 'DELETE'
                    },
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire('Sukses', res.msgServer, 'success');
                    }
                });
            });

        });
    </script>
@endpush
