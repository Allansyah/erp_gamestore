@extends('layouts.main')

@push('css')
    <link href="{{ url('assets/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet" type="text/css" />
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

@section('btnTambah')
    @can('create master/kategori-produk')
        <div class="card-toolbar">
            <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modal-kategori"
                id="tambah"><i class="fas fa-list-check"></i> Tambah Kategori </a>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card card-docs flex-row-fluid mb-2">

        <!--begin::Card Body-->
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <!--begin::Datatable-->
            <div class="table-responsive">
                <table id="kategori-table" class="table align-middle table-row-bordered fs-6 gy-5">
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th class="text-left">Nama</th>
                            <th class="text-left">Slug</th>
                            <th class="text-left">Deskripsi</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="modal fade" id="modal-kategori" data-backdrop="static">
            <div class="modal-dialog modal-dialog-scrollable modal-md">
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
                                        transform="rotate(-45 6 17.3137)" fill="currentColor" />
                                    <rect x="7.41422" y="6" width="16" height="2" rx="1"
                                        transform="rotate(45 7.41422 6)" fill="currentColor" />
                                </svg>
                            </span>
                            <!--end::Svg Icon-->
                        </div>
                        <!--end::Close-->
                    </div>

                    <div class="modal-body">
                        <form class="form-horizontal" action="#" id="formku" name="formku">
                            <input type="hidden" class="form-control" id="mode_form" name="mode_form" value="Tambah">
                            <input type="hidden" name="id_kategori" id="id_kategori" value="">
                            <div class="col-md-12 row">

                                <div class="form-group mb-2">
                                    <label for="nama" class="form-label col-md-12 required ">Kategori</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                        autocomplete="off" id="nama" name="nama">
                                </div>

                                <div class="form-group mb-2">
                                    <label for="slug" class="form-label col-md-12 required ">Slug Kategori</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true" readonly
                                        id="slug" name="slug">
                                </div>

                                <div class="form-group mb-2">
                                    <label for="deskripsi" class="form-label col-md-12 ">Deskripsi</label>
                                    <textarea class="form-control col-md-12" type="text" data-kt-autosize="true" autocomplete="off" rows="6"
                                        id="deskripsi" name="deskripsi"> </textarea>
                                </div>

                                <div class="form-group mb-5 mt-8 m-1 row">

                                    <div class="form-check form-switch form-check-custom form-check-solid">
                                        <input class="form-check-input" type="checkbox" value="" id="tglBTN"
                                            name="tglBTN" />
                                        <label class="form-check-label required" for="tglBTN">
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
    {{--    {{ $dataTable->scripts() }} --}}
    <script src="{{ url('assets/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ url('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ url('assets/js/custom/jquery.maskMoney.min.js') }}"></script>

    <script>
        $(function() {
            window.LaravelDataTables = window.LaravelDataTables || {};
            window.LaravelDataTables["kategori-table"] = $("#kategori-table").DataTable({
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
                    "url": "{{ url('master/kategori-produk') }}",
                    "type": "GET",
                    "data": function(data) {
                        for (var i = 0, len = data.columns.length; i < len; i++) {
                            if (!data.columns[i].search.value) delete data.columns[i].search;
                            if (data.columns[i].searchable === true) delete data.columns[i].searchable;
                            if (data.columns[i].orderable === true) delete data.columns[i].orderable;
                            if (data.columns[i].data === data.columns[i].name) delete data.columns[i]
                                .name;
                        }
                        delete data.search.regex;
                    }
                },
                "columns": [{
                    "data": "DT_RowIndex",
                    "orderable": false,
                    "searchable": false,
                    "className": "text-center"
                }, {
                    "data": "name",
                    "orderable": false,
                    "searchable": false
                }, {
                    "data": "slug",
                    "orderable": true,
                    "searchable": true
                }, {
                    "data": "description",
                    "orderable": true,
                    "searchable": true,
                    "className": "text-left"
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
                "order": [
                    [1, "asc"]
                ],
                "select": {
                    "style": "single"
                },
            });
        });
    </script>

    <script>
        var switchStatus = false;
        jQuery(document).ready(function() {
            $("#tglBTN").on('change', function() {
                if ($(this).is(':checked')) {
                    switchStatus = $(this).is(':checked');
                    $(this).val(1);
                    console.log("Switch is checked, value:", $(this).val());
                } else {
                    switchStatus = $(this).is(':checked');
                    $(this).val(0);
                    console.log("Switch is unchecked, value:", $(this).val());
                }
            });

            $('#modal-kategori').modal({
                backdrop: 'static',
                keyboard: false
            })

            $('#nama').on('keyup', function() {
                var title = $(this).val();
                var slug = slugify(title, {
                    lower: true
                });
                $('#slug').val(slug);

            });

            $('#tambah').on('click', function() {
                handleClearForm();
            });

            function handleClearForm() {
                $('#formku').each(function() {
                    this.reset();
                });
                $('#mode_form').val('Tambah');
                $('input[name=tglBTN]').prop('checked', false);
            }

            $('#saveBtn').on('click', function() {

                var is_error = false;
                var reason = '';
                var fill_data = new FormData();
                fill_data.append('mode_form', $('#mode_form').val());
                fill_data.append('id_kategori', $('#id_kategori').val());
                fill_data.append('nama', $('#nama').val());
                fill_data.append('slug', $('#slug').val());
                fill_data.append('deskripsi', $('#deskripsi').val());
                fill_data.append('toggle', $('#tglBTN').val());

                var is_public = false;
                if ($('#is_public').is(":checked")) is_public = true;
                fill_data.append('is_public', is_public);


                if ($('#nama').val() === '' || $('#nama').val() === null) {
                    is_error = true;
                    toastr.error('Nama Produk Tidak Boleh Kosong');
                }


                if (!is_error) {
                    $.ajax({
                        method: 'POST',
                        url: '{{ url('master/kategori-produk') }}',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        cache: false,
                        contentType: false,
                        processData: false,
                        dataType: 'json',
                        data: fill_data,
                        success: function(data) {
                            // // jQuery.parseJSON(data);
                            // console.log(data.msgServer);
                            if (data.success === true) {
                                toastr.success(data.message);
                                $('#modal-kategori').modal('hide');
                                $('#kategori-table').DataTable().ajax.reload();
                            } else {
                                toastr.error(data.message);
                                // show_notify('green', data.msgServer);
                            }
                        },
                        fail: function(e) {
                            toastr.error(e);
                        }
                    });
                }
                return false;

            });

            $('body').on('click', '.edit', function() {
                let id = $(this).data('id')
                $.ajax({
                    method: 'get',
                    url: `{{ url('master/kategori-produk/') }}/${id}/edit`,
                    //  data: {'id': id},
                    success: function(res) {
                        $('#modelHeading').html("Ubah Data");
                        $('#modal-kategori').modal('show');
                        $('#mode_form').val('Ubah');
                        $('#id_kategori').val(res.id);
                        $('#nama').val(res.name);
                        $('#slug').val(res.slug);
                        $('textarea#deskripsi').val(res.description);

                        if (res.is_active == 0) {
                            // turn toggle switch off
                            $("#tglBTN").attr("checked", false);
                            $(this).val(1);
                            $('#activate').click();
                        } else {
                            // turn toggle switch ON
                            $('#tglBTN').attr("checked", true);
                            $(this).val(0);
                            $('#activate').click();
                        }

                    }
                })


            });

            $('body').on('click', '.delete', function() {
                let data = $(this).data()

                Swal.fire({
                    title: 'Apakah Kamu Yakin?',
                    text: "ingin menghapus " + data.name + " dari Kategori Produk ?",
                    icon: 'warning',
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Ya, Hapus!',
                    confirmButtonColor: '#2e4aff',
                    cancelButtonColor: '#da0011'
                }).then((result) => {
                    if (result.isConfirmed) {


                        //fetch to delete data
                        $.ajax({
                            method: 'DELETE',
                            dataType: 'json',
                            url: `{{ url('master/kategori-produk/') }}/${data.id}`,
                            type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                            data: {
                                _token: $('meta[name="csrf-token"]').attr(
                                    'content') // CSRF protection
                            },
                            success: function(data) {
                                if (data.success === true) {
                                    toastr.success(data.msgServer);
                                    $('#kategori-table').dataTable().fnClearTable();
                                } else {
                                    toastr.warning(data.msgServer);
                                }
                            },
                            fail: function(e) {
                                toastr.error(e);
                            }
                        });

                    }
                })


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
