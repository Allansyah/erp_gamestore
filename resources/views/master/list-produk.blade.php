@extends('layouts.main')

@push('css')
    <link href="{{url('assets/datatables/dataTables.bootstrap5.min.css')}}" rel="stylesheet" type="text/css"/>
    <style>
        input[type="checkbox"] {
            appearance: none;
            background-color: #fff;
            margin: 0;
            font: inherit;
            color: currentColor;
            width: 1.15em;
            height: 1.15em;
            border: 0.15em solid currentColor;
            border-radius: 0.15em;
            transform: translateY(-0.075em);
        }

        #image-preview {
            width: 300px;
            height: 300px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
        }

    </style>
@endpush

@section('btnTambah')
    @can('create master/produk')
        <div class="card-toolbar">
            <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal"
               data-bs-target="#modal-produk" id="tambah"><i class="fas fa-boxes-stacked"></i> Tambah Produk </a>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card card-docs flex-row-fluid mb-2">

        <!--begin::Card Body-->
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <!--begin::Datatable-->
            <div class="table-responsive">
                <table id="produk-table" class="table align-middle table-row-bordered fs-6 gy-5">
                    <thead>
                    <tr>
                        <th class="text-center">Image</th>
                        <th class="text-left">Produk</th>
                        <th class="text-center">Barcode</th>
                        <th class="text-center">Stok</th>
                        <th class="text-left">Harga</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="modal fade" id="modal-produk" data-backdrop="static">
            <div class="modal-dialog modal-dialog-scrollable modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title" id="modelHeading">Tambah Produk</h3>

                        <!--begin::Close-->
                        <div class="btn btn-sm btn-icon btn-active-color-primary" data-bs-dismiss="modal">
                            <!--begin::Svg Icon | path: icons/duotune/arrows/arr061.svg-->
                            <span class="svg-icon svg-icon-1">
								<svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
									<rect opacity="0.5" x="6" y="17.3137" width="16" height="2" rx="1"
                                          transform="rotate(-45 6 17.3137)" fill="currentColor"/>
									<rect x="7.41422" y="6" width="16" height="2" rx="1"
                                          transform="rotate(45 7.41422 6)" fill="currentColor"/>
								</svg>
							</span>
                            <!--end::Svg Icon-->
                        </div>
                        <!--end::Close-->
                    </div>

                    <div class="modal-body">
                        <form class="form-horizontal" action="#" id="formku" name="formku">
                            <input type="hidden" class="form-control" id="mode_form" name="mode_form"
                                   value="Tambah">
                            <input type="hidden" name="id_produk" id="id_produk" value="">
                            <div class="col-md-12 row">


                                <div class="form-group mb-2">
                                    <label for="kategori" class="form-label col-md-12 required ">Kategori Produk</label>
                                    <select name="kategori" id="kategori" class="form-control">
                                        <option></option>
                                        @foreach ($kategori as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach

                                    </select>
                                </div>

                                <div class="form-group mb-2">
                                    <label for="nama" class="form-label col-md-12 required ">Nama Produk</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           autocomplete="off"
                                           id="nama" name="nama">
                                </div>


                                <div class="form-group mb-2">
                                    <label for="slug" class="form-label col-md-12 required ">Slug Produk</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true" readonly
                                           id="slug" name="slug">
                                </div>
                                <div class="form-group mb-2">
                                    <label for="barcode" class="form-label col-md-12">Barcode Produk</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           autocomplete="off"
                                           id="barcode" name="barcode">
                                </div>

                                <div class="form-group mb-2">
                                    <label for="stok" class="form-label col-md-12">Stok Produk</label>
                                    <input class="form-control col-md-12" type="number" data-kt-autosize="true"
                                           autocomplete="off"
                                           id="stok" name="stok">
                                </div>

                                <div class="form-group mb-2">
                                    <label for="harga" class="form-label col-md-12 required">Harga Produk</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           autocomplete="off"
                                           id="harga" name="harga">
                                </div>

                                <div class="form-group mb-2">
                                    <label for="file-upload" class="form-label col-md-12 required">Gambar Produk</label>
                                    <input type="file" class="mb-5" id="file-upload" accept="image/jpeg, image/png">
                                    <br>
                                    <img id="image-preview" class="image-input-wrapper w-175px h-175px"
                                         src="{{url('assets/media/svg/files/blank-image.svg')}}"
                                         alt="Uploaded Image Preview">
                                    <span id="file-info"></span>
                                </div>
                                <div class="form-group mb-5 mt-8 m-1 row">
                                    <div class="form-check form-switch form-check-custom form-check-solid">
                                        <input class="form-check-input" type="checkbox" value="" id="tglBTN"
                                               name="tglBTN"/>
                                        <label class="form-check-label required" for="flexSwitchChecked">
                                            Is active
                                        </label>
                                    </div>


                                </div>

                            </div>
                        </form>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="saveBtn">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
        <!--end::Card Body-->
    </div>
@endsection

@push('js')
    {{--    {{ $dataTable->scripts() }}--}}
    <script src="{{url('assets/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{url('assets/datatables/dataTables.bootstrap5.min.js')}}"></script>
    <script src="{{url('assets/js/custom/jquery.maskMoney.min.js')}}"></script>

    <script>
        $(function () {
            window.LaravelDataTables = window.LaravelDataTables || {};
            window.LaravelDataTables["produk-table"] = $("#produk-table").DataTable({
                "serverSide": true,
                "processing": true,
                language: {
                    'paginate': {
                        'previous': '<span class="fas fa-angle-double-left"></span>',
                        'next': '<span class="fas fa-angle-double-right"></span>'
                    }
                },
                "lengthMenu": [
                    [10, 30, 50, 100, -1],
                    [10, 30, 50, 100, "All"]
                ],
                "ajax": {
                    "url": "{{url('master/produk')}}",
                    "type": "GET",
                    "data": function (data) {
                        for (var i = 0, len = data.columns.length; i < len; i++) {
                            if (!data.columns[i].search.value) delete data.columns[i].search;
                            if (data.columns[i].searchable === true) delete data.columns[i].searchable;
                            if (data.columns[i].orderable === true) delete data.columns[i].orderable;
                            if (data.columns[i].data === data.columns[i].name) delete data.columns[i].name;
                        }
                        delete data.search.regex;
                    }
                },
                "columns": [{
                    "data": "image",
                    "orderable": false,
                    "searchable": false,
                    "className": "text-center"
                }, {
                    "data": "title",
                    "orderable": false,
                    "searchable": false
                }, {
                    "data": "barcode",
                    "orderable": true,
                    "searchable": true,
                    "className": "text-center"
                }, {
                    "data": "quantity",
                    "orderable": true,
                    "searchable": true,
                    "className": "text-center"
                }, {
                    "data": "price",
                    "orderable": true,
                    "searchable": true
                }, {
                    "data": "status",
                    "orderable": true,
                    "searchable": true,
                    "className": "text-center"
                }, {
                    "data": "action",
                    "orderable": false,
                    "searchable": false,
                    "width": 100,
                    "className": "text-center"
                }],
                "order": [[1, "asc"]],
                "select": {"style": "single"},
            });
        });
    </script>

    <script>
        var switchStatus = false;
        jQuery(document).ready(function () {
            var APP_URL = {!! json_encode(url('/')) !!}
            $("#kategori").select2({
                placeholder: "Pilih Kategori Produk...",
                allowClear: !0,
                tags: true,
                dropdownParent: $("#modal-produk")
            });

            $('#modal-produk').modal({backdrop: 'static', keyboard: false})

            // $("#tglBTN").on('change', function () {
            //     if ($(this).is(':checked')) {
            //         switchStatus = $(this).is(':checked');
            //         $(this).val(1);
            //
            //     } else {
            //         switchStatus = $(this).is(':checked');
            //         $(this).val(0);
            //     }
            // });

            $("#tglBTN").on('change', function () {
                switchStatus = $(this).is(':checked');
                $(this).val(switchStatus ? 1 : 0);
            });

            $('#nama').on('keyup', function () {
                var title = $(this).val();
                var slug = slugify(title, {
                    lower: true
                });
                $('#slug').val(slug);

            });

            $('#tambah').on('click', function () {
                handleClearForm();
            });

            function handleClearForm() {
                $('#formku').each(function () {
                    this.reset();
                });
                $('#mode_form').val('Tambah');
                $("#kategori").val('').trigger('change')
                $('input[name=tglBTN]').prop('checked', false);
                $("#image-preview").attr("src",APP_URL +'/assets/media/svg/files/blank-image.svg');
            }

            $('#saveBtn').on('click', function () {

                var is_error = false;
                var reason = '';
                var fill_data = new FormData();
                fill_data.append('mode_form', $('#mode_form').val());
                fill_data.append('id_produk', $('#id_produk').val());
                fill_data.append('kategori', $('#kategori').val());
                fill_data.append('nama', $('#nama').val());
                fill_data.append('slug', $('#slug').val());
                fill_data.append('barcode', $('#barcode').val());
                fill_data.append('stok', $('#stok').val());
                fill_data.append('harga', $('#harga').val());
                fill_data.append('toggle', $('#tglBTN').val());
                fill_data.append('image', $('#file-upload')[0].files[0]);
                // var is_public = false;
                // if ($('#is_public').is(":checked")) is_public = true;

                var is_public = $('#is_public').is(":checked") ? 1 : 0;
                fill_data.append('is_public', is_public);


                if ($('#nama').val() === '' || $('#nama').val() === null) {
                    is_error = true;
                    toastr.error('Nama Produk Tidak Boleh Kosong');
                }
                if ($('#kategori').val() === '' || $('#kategori').val() === null) {
                    is_error = true;
                    toastr.error('Pilih Kategori Produk Terlebih Dahulu');
                }
                if ($('#harga').val() === '' || $('#harga').val() === null) {
                    is_error = true;
                    toastr.error('Harga Produk Tidak Boleh Kosong');
                }


                if (!is_error) {
                    $.ajax({
                        method: 'POST',
                        url: '{{url('master/produk')}}',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        cache: false,
                        contentType: false,
                        processData: false,
                        dataType: 'json',
                        data: fill_data,
                        success: function (data) {
                            // // jQuery.parseJSON(data);
                            // console.log(data.msgServer);
                            if (data.success === true) {
                                toastr.success(data.message);
                                $('#modal-produk').modal('hide');
                                $('#produk-table').DataTable().ajax.reload();
                            } else {
                                toastr.error(data.message);
                                // show_notify('green', data.msgServer);
                            }
                        },
                        fail: function (e) {
                            toastr.error(e);
                        }
                    });
                }
                return false;

            });

            $('body').on('click', '.edit', function () {
                let id = $(this).data('id')
                $.ajax({
                    method: 'get',
                    url: `{{ url('master/produk/') }}/${id}/edit`,
                    //  data: {'id': id},
                    success: function (res) {
                        $('#modelHeading').html("Ubah Data");
                        $('#modal-produk').modal('show');
                        $('#mode_form').val('Ubah');
                        $('#id_produk').val(res.kategori.id);
                        $('#nama').val(res.kategori.name);
                        $('#slug').val(res.kategori.slug);
                        $('#barcode').val(res.kategori.barcode);
                        $('#harga').val(res.kategori.price);
                        $('#stok').val(res.kategori.quantity);
                        $('select[name="kategori"]').val(res.kategori.kategori_id).trigger("change");

                        var isActive = parseInt(res.kategori.is_active) === 1;
                        console.log(isActive); // For debugging
                        $('#tglBTN').prop('checked', isActive).val(isActive ? 1 : 0);

                        $("#image-preview").attr("src", res.image ? res.image : '{{ asset('/assets/media/svg/files/blank-image.svg') }}');
                        // $("#image-preview").attr("src",res.image);
                    }
                })


            });

            $('body').on('click', '.delete', function () {
                let data = $(this).data()

                Swal.fire({
                    title: 'Apakah Kamu Yakin?',
                    text: "ingin menghapus Produk " + data.name,
                    icon: 'warning',
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Ya, Hapus!',
                    confirmButtonColor: '#364def',
                    cancelButtonColor: '#ba1526'
                }).then((result) => {
                    if (result.isConfirmed) {


                        //fetch to delete data
                        $.ajax({
                            method: 'DELETE',
                            dataType: 'json',
                            url: `{{url('master/produk/')}}/${data.id}`,
                            type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content') // CSRF protection
                            },
                            success: function (data) {
                                if (data.success === true) {
                                    toastr.success(data.message);
                                    $('#produk-table').dataTable().fnClearTable();
                                } else {
                                    toastr.warning(data.message);
                                }
                            },
                            fail: function (e) {
                                toastr.error(e);
                            }
                        });

                    }
                })


            });

            const fileUpload = document.getElementById('file-upload');
            const imagePreview = document.getElementById('image-preview');
            const fileInfo = document.getElementById('file-info');

            fileUpload.addEventListener('change', function (event) {
                const file = event.target.files[0];

                // Check file extension
                const allowedExtensions = ['jpeg', 'jpg', 'png'];
                const extension = file.name.split('.').pop().toLowerCase();
                if (!allowedExtensions.includes(extension)) {
                    toastr.error("Invalid file type. Please select a JPEG or PNG image.");
                    // fileInfo.textContent = 'Invalid file type. Please select a JPEG or PNG image.';
                    imagePreview.src = APP_URL + '/assets/media/svg/files/blank-image.svg';
                    $('#file-upload').val('');
                    return;
                }

                // Check file size (optional)
                const maxSize = 1024 * 1024; // 1MB in bytes
                if (file.size > maxSize) {
                    toastr.error("File size exceeds limit (1MB). Please choose a smaller image.");
                    // fileInfo.textContent = 'File size exceeds limit (1MB). Please choose a smaller image.';
                    imagePreview.src = APP_URL + '/assets/media/svg/files/blank-image.svg';
                    $('#file-upload').val('');
                    return;
                }

                // Preview image
                const reader = new FileReader();
                reader.onload = function (e) {
                    imagePreview.src = e.target.result;
                };
                reader.readAsDataURL(file);

                // Display file info
                // fileInfo.textContent = `File: ${file.name} - Size: ${(file.size / 1024).toFixed(2)}KB`;
            });

            $('#harga').maskMoney({
                prefix: 'Rp ',
                thousands: '.',
                decimal: ',',
                precision: 0 // Adjust the precision as needed
            });
        });

        function slugify(text) {
            return text
                .toString() // Cast to string
                .toLowerCase() // Convert the string to lowercase letters
                .normalize('NFD') // The normalize() method returns the Unicode Normalization Form of a given string.
                .trim() // Remove whitespace from both sides of a string
                .replace(/\s+/g, '-') // Replace spaces with -
                .replace(/[^\w\-]+/g, '') // Remove all non-word chars
                .replace(/\-\-+/g, '-'); // Replace multiple - with single -
        }
    </script>


@endpush
