@extends('layouts.main')

@push('css')
    <link href="{{ asset('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
@endpush

{{-- BUTTON TAMBAH --}}
@section('btnTambah')
    @can('create game/kategori-game')
        <div class="mt-4 mb-3">
            <button class="btn btn-primary fw-semibold px-4 py-2 shadow-sm hover:shadow-md transition-all duration-200"
                id="btnTambah">
                <i class="fas fa-plus-circle me-2"></i> Tambah Kategori
            </button>
        </div>
    @endcan
@endsection

@section('content')
    <div class="container-fluid px-0">
        <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="card-body p-0">

                <div class="p-4">
                    <table class="table table-bordered align-middle w-100" id="kategori-table">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="text-center" width="50">No</th>
                                <th class="text-center" width="80">Gambar</th>
                                <th>Nama</th>
                                <th>Code</th>
                                <th>Deskripsi</th>
                                <th class="text-center" width="100">Status</th>
                                <th class="text-center" width="120">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL --}}
    <div class="modal fade" id="modalKategori" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <form id="formKategori" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id_kategori">
                <input type="hidden" name="mode_form" value="Tambah">
                <input type="hidden" name="delete_image_flag" value="0">

                <div class="modal-content rounded-3 border-0 shadow-xl">
                    <div class="modal-header bg-gradient-to-r from-indigo-600 to-blue-600 text-white rounded-t-3 border-0">
                        <h5 class="modal-title fw-bold flex items-center gap-2">
                            <i class="fas fa-gamepad"></i> Form Kategori Game
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4">

                        {{-- INPUT GAMBAR --}}
                        <div class="mb-4 bg-gray-50 rounded-xl p-4 border border-gray-200">
                            <label class="form-label fw-semibold text-gray-700 mb-2 flex items-center gap-2">
                                <i class="fas fa-image text-indigo-500"></i> Gambar Icon Game
                            </label>
                            <input type="file" name="image"
                                class="form-control border-gray-300 focus:border-indigo-500 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 rounded-lg"
                                id="inputGambar" accept="image/*">

                            <div class="img-preview-container mt-3 text-center" id="previewContainer"
                                style="display: none;">
                                <div class="relative inline-block">
                                    <img src="" id="imgPreview"
                                        class="w-24 h-24 object-cover rounded-xl shadow-md border-2 border-indigo-300">
                                </div>
                                <div class="mt-2">
                                    <button type="button"
                                        class="btn btn-sm bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-lg transition-all duration-200 shadow-sm"
                                        id="btnHapusGambar" style="display:none;">
                                        <i class="fas fa-trash-alt me-1"></i> Hapus Gambar
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-gray-700 required">Nama Kategori</label>
                            <input type="text" name="nama"
                                class="form-control border-gray-300 focus:border-indigo-500 focus:ring focus:ring-indigo-200 rounded-lg"
                                placeholder="Masukkan nama kategori" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-gray-700 required">Code</label>
                            <input type="text" name="code"
                                class="form-control bg-gray-100 border-gray-300 text-gray-600 rounded-lg" readonly required>
                            <small class="text-muted">*Kode akan otomatis terisi dari nama kategori</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-gray-700">Deskripsi</label>
                            <textarea name="deskripsi"
                                class="form-control border-gray-300 focus:border-indigo-500 focus:ring focus:ring-indigo-200 rounded-lg"
                                rows="3" placeholder="Tulis deskripsi kategori..."></textarea>
                        </div>

                        <div class="form-check form-switch p-0">
                            <label class="switch">
                                <input class="form-check-input" type="checkbox" name="toggle" value="1">
                                <span class="slider round"></span>
                            </label>
                            <label class="form-check-label ms-3 fw-medium text-gray-700">Aktifkan Kategori</label>
                        </div>

                    </div>

                    <div class="modal-footer bg-gray-50 border-0 rounded-b-3">
                        <button type="button"
                            class="btn btn-light border-gray-300 px-4 py-2 rounded-lg hover:bg-gray-100 transition-all duration-200"
                            data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Batal
                        </button>
                        <button type="submit"
                            class="btn btn-primary px-4 py-2 rounded-lg shadow-sm hover:shadow-md transition-all duration-200">
                            <i class="fas fa-save me-1"></i> Simpan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Custom Switch CSS --}}
    <style>
        /* Custom Switch Styling */
        .switch {
            position: relative;
            display: inline-block;
            width: 52px;
            height: 26px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: 0.3s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.3s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #4f46e5;
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }

        /* Required field indicator */
        .required:after {
            content: " *";
            color: #ef4444;
            font-weight: bold;
        }

        /* Image preview container */
        .img-preview-container {
            margin-top: 10px;
            display: none;
        }

        /* Table styling overrides */
        #kategori-table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            padding: 12px 8px;
        }

        #kategori-table td {
            vertical-align: middle;
            padding: 12px 8px;
        }

        /* Button action styling */
        .btn-action {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            transition: all 0.2s ease;
        }

        /* DataTables customization */
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_processing,
        .dataTables_wrapper .dataTables_paginate {
            margin-bottom: 1rem;
        }

        .dataTables_wrapper .dataTables_filter input {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            margin-left: 8px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            padding: 6px 12px !important;
            margin: 0 2px;
        }

        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #4f46e5 !important;
            color: white !important;
            border-color: #4f46e5 !important;
        }
    </style>
@endsection

@push('js')
    <script src="{{ asset('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>

    <script>
        let table;
        let currentImageUrl = '';

        $(function() {

            table = $('#kategori-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ url('/game/kategori-game') }}",
                columns: [{
                        data: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'image',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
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
                        searchable: false,
                        className: 'text-center'
                    },
                    {
                        data: 'action',
                        orderable: false,
                        searchable: false,
                        className: 'text-center'
                    },
                ],
                language: {
                    processing: '<div class="spinner-border text-indigo-500" role="status"><span class="visually-hidden">Loading...</span></div>',
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "→",
                        previous: "←"
                    }
                }
            });

            $('#btnTambah').on('click', function() {
                $('#formKategori')[0].reset();
                $('[name=mode_form]').val('Tambah');
                $('[name=id_kategori]').val('');
                $('[name=delete_image_flag]').val('0');
                $('[name=toggle]').prop('checked', false);

                $('#previewContainer').hide();
                $('#imgPreview').attr('src', '');
                $('#btnHapusGambar').hide();
                currentImageUrl = '';

                $('#modalKategori').modal('show');
            });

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

            $('#inputGambar').on('change', function(e) {
                let file = e.target.files[0];
                if (file) {
                    let reader = new FileReader();
                    reader.onload = function(e) {
                        $('#imgPreview').attr('src', e.target.result);
                        $('#previewContainer').fadeIn(200);
                        $('#btnHapusGambar').hide();
                        $('[name=delete_image_flag]').val('0');
                    }
                    reader.readAsDataURL(file);
                } else {
                    if (currentImageUrl) {
                        $('#imgPreview').attr('src', currentImageUrl);
                        $('#previewContainer').fadeIn(200);
                        $('#btnHapusGambar').show();
                    } else {
                        $('#previewContainer').fadeOut(200);
                    }
                }
            });

            $('#btnHapusGambar').on('click', function() {
                $('#imgPreview').attr('src', '');
                $('#previewContainer').fadeOut(200);
                $('#inputGambar').val('');
                $('[name=delete_image_flag]').val('1');
            });

            $('#formKategori').on('submit', function(e) {
                e.preventDefault();

                let formData = new FormData(this);

                $.ajax({
                    url: "{{ url('/game/kategori-game') }}",
                    method: "POST",
                    data: formData,
                    contentType: false,
                    processData: false,
                    success: function(res) {
                        $('#modalKategori').modal('hide');
                        table.ajax.reload();
                        Swal.fire('Sukses!', res.message, 'success');
                    },
                    error: function(xhr) {
                        let msg = 'Cek kembali inputan anda';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire('Gagal!', msg, 'error');
                    }
                });
            });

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

                    currentImageUrl = res.image_url;
                    if (res.image) {
                        $('#imgPreview').attr('src', res.image_url);
                        $('#previewContainer').fadeIn(200);
                        $('#btnHapusGambar').fadeIn(200);
                    } else {
                        $('#imgPreview').attr('src', '');
                        $('#previewContainer').fadeOut(200);
                        $('#btnHapusGambar').hide();
                    }
                    $('#inputGambar').val('');

                    $('#modalKategori').modal('show');
                });
            });

            $(document).on('click', '.delete', function() {
                if (!confirm('Apakah Anda yakin ingin menghapus kategori ini?')) return;

                let id = $(this).data('id');

                $.ajax({
                    url: "{{ url('/game/kategori-game') }}/" + id,
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        _method: 'DELETE'
                    },
                    success: function(res) {
                        table.ajax.reload();
                        Swal.fire('Terhapus!', res.msgServer, 'success');
                    },
                    error: function() {
                        Swal.fire('Error!', 'Gagal menghapus data', 'error');
                    }
                });
            });

        });
    </script>
@endpush
