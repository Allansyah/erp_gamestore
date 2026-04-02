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
    </style>
@endpush


@section('content')
    <div class="card card-docs flex-row-fluid mb-2">

        <!--begin::Card Body-->
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <form class="form-horizontal" action="#" id="formku" name="formku">
                <input type="hidden" class="form-control" id="mode_form" name="mode_form"
                       value="Tambah">
                <input type="hidden" name="id_user" id="id_user" value="">
                <div class="col-md-12 row">
                    <div class="form-group col-md-6 mb-2">
                        <label for="kategori" class="form-label col-md-12 required " >Kategori Produk</label>
                        <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                               id="kategori" name="kategori" >
                    </div>

                    <div class="form-group col-md-6 mb-2">
                        <label for="nama" class="form-label col-md-12 required ">Nama Produk</label>
                        <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                               id="nama" name="nama">
                    </div>


                    <div class="form-group col-md-6 mb-2">
                        <label for="slug" class="form-label col-md-12 required ">Slug Produk</label>
                        <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                               id="slug" name="slug">
                    </div>
                    <div class="form-group col-md-6 mb-2">
                        <label for="wa" class="form-label col-md-12 required ">Barcode Produk</label>
                        <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                               id="wa" name="wa">
                    </div>

                    <div class="form-group col-md-6 mb-2">
                        <label for="email" class="form-label col-md-12 required">Stok Produk</label>
                        <input class="form-control col-md-12" type="email" data-kt-autosize="true"
                               id="email" name="email">
                    </div>

                    <div class="form-group col-md-6 mb-2">
                        <label for="alamat" class="form-label col-md-12 required">Harga Produk</label>
                        <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                  id="alamat" name="alamat">
                    </div>

                    <div class="form-group mb-6">
                        <!--begin::Label-->
                        <label class="col-lg-12 col-form-label fw-semibold fs-6">Gambar Produk</label>
                        <!--end::Label-->
                        <!--begin::Col-->
                        <div class="col-lg-12">
                            <!--begin::Image input-->
                            <div class="image-input image-input-outline"
                                 data-kt-image-input="true">
                                <!--begin::Preview existing avatar-->
                                <div class="image-input-wrapper w-175px h-175px bg-light" id="img_profile"></div>
                                <!--end::Preview existing avatar-->
                                <!--begin::Label-->
                                <label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                       data-kt-image-input-action="change"
                                       data-bs-toggle="tooltip" title="Change Image">
                                    <i class="bi bi-pencil-fill fs-7"></i>
                                    <!--begin::Inputs-->
                                    <input type="file" name="foto_profil" id="foto_profil" />
                                    <input type="hidden" name="logo_remove" />
                                    <!--end::Inputs-->
                                </label>
                                <!--end::Label-->
                                <!--begin::Cancel-->
                                <span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow"
                                      data-kt-image-input-action="cancel"
                                      data-bs-toggle="tooltip" title="Cancel Image">
																	<i class="bi bi-x fs-2"></i>
																</span>
                                <!--end::Cancel-->
                            </div>
                            <!--end::Image input-->
                            <!--begin::Hint-->
                            <div class="form-text">Allowed file types: png, jpg, jpeg. Max Size 1MB</div>
                            <!--end::Hint-->
                        </div>
                        <!--end::Col-->
                    </div>



                </div>
            </form>

        </div>



        <!--end::Card Body-->
    </div>
@endsection

@push('js')
    {{--    {{ $dataTable->scripts() }}--}}
    <script src="{{url('assets/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{url('assets/datatables/dataTables.bootstrap5.min.js')}}"></script>



    <script>
        jQuery(document).ready(function () {

            $('#saveBtn').on('click', function () {

                var is_error = false;
                var reason = '';
                var fill_data = new FormData();
                fill_data.append('mode_form', $('#mode_form').val());
                fill_data.append('id_user', $('#id_user').val());
                fill_data.append('nama', $('#nama').val());
                fill_data.append('username', $('#username').val());
                fill_data.append('password', $('#password').val());
                fill_data.append('email', $('#email').val());
                fill_data.append('telp', $('#telp').val());
                fill_data.append('userRole', $('#userRole').val());
                // fill_data.append('akses', $('#akses').val())

                // fill_data.append('profil_foto', $('#profil_foto').prop('files')[0]);
                var is_public = false;
                if ($('#is_public').is(":checked")) is_public = true;
                fill_data.append('is_public', is_public);


                if ($('#nama').val() === '' || $('#nama').val() === null) {
                    is_error = true;
                    toastr.error('Nama Lengkap Tidak Boleh Kosong');
                }
                if ($('#username').val() === '' || $('#username').val() === null) {
                    is_error = true;
                    toastr.error('Username Tidak Boleh Kosong');
                }
                if ($('#email').val() === '' || $('#email').val() === null) {
                    is_error = true;
                    toastr.error('Email Tidak Boleh Kosong');
                }
                if ($('#telp').val() === '' || $('#telp').val() === null) {
                    is_error = true;
                    toastr.error('No.Telp Tidak Boleh Kosong');
                }
                if ($('#userRole').val() === '' || $('#userRole').val() === null) {
                    is_error = true;
                    toastr.error('Role User Tidak Boleh Kosong');
                }


                if (!is_error) {
                    $.ajax({
                        method: 'POST',
                        url: '{{url('konfigurasi/user')}}',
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
                                toastr.success(data.msgServer);
                                $('#modalAction').modal('hide');
                                $('#user-table').DataTable().ajax.reload();
                            } else {
                                toastr.error(data.msgServer);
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
            $('#nama').on('keyup', function() {
                var title = $(this).val();

                var slug = slugify(title, {
                    lower: true
                });
                $('#slug').val(slug);

            });
        });

        function slugify(text) {
            return text
                .toString() // Cast to string
                .toLowerCase() // Convert the string to lowercase letters
                .normalize('NFD') // The normalize() method returns the Unicode Normalization Form of a given string.
                .trim() // Remove whitespace from both sides of a string
                .replace(/\s+/g, '-') // Replace spaces with -
                .replace(/[^\w\-]+/g, '-') // Remove all non-word chars
                .replace(/\-\-+/g, '-'); // Replace multiple - with single -
        }
    </script>


@endpush
