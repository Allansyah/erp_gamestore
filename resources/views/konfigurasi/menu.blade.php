@extends('layouts.main')

@push('css')
<link href="{{url('assets/datatables/dataTables.bootstrap5.min.css')}}" rel="stylesheet" type="text/css" />

@endpush

@section('btnTambah')
@can('create konfigurasi/menu')
<div class="card-toolbar">
    <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal"
        data-bs-target="#modalAction" id="tambah"><i class="fas fa-user-plus"></i> Tambah Menu </a>
</div>
@endcan
@endsection

@section('content')
<div class="card card-docs flex-row-fluid mb-2">
    <!--begin::Card Body-->
    <div class="card-body fs-6 py-15 px-10 text-gray-700">
        <!--begin::Datatable-->
        <div class="table-responsive">
            <table id="menu-table" class="table align-middle table-row-bordered table-striped fs-6 gy-5">

            </table>
        </div>
    </div>

    <div class="modal fade" id="modalAction">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="modelHeading">Tambah Menu</h3>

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
                        <input type="hidden" class="form-control" id="mode_form" name="mode_form"
                            value="Tambah">
                        <input type="hidden" name="id_menu" id="id_menu" value="">
                        <div class="col-md-12 row">
                            <div class="form-group col-md-6 mb-2">
                                <label for="nama" class="form-label col-md-12">Nama Menu</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="nama" name="nama">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="urlMenu" class="form-label col-md-12">Url Menu</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="urlMenu" name="urlMenu">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="iconMenu" class="form-label col-md-12">Icon Menu</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="iconMenu" name="iconMenu">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="guardName" class="form-label col-md-12">Parent Menu</label>
                                <select name="parentMenu" id="parentMenu" class="form-control">
                                    <option></option>
                                    @foreach ($parent as $parentMenu)
                                    <option value="{{ $parentMenu->id }}">{{ $parentMenu->name }}</option>
                                    @endforeach

                                </select>
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="iconMenu" class="form-label col-md-12">Index Menu</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="indexMenu" name="indexMenu">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="iconMenu" class="form-label col-md-12">Heading Menu</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="headingMenu" name="headingMenu">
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
{{-- {{ $dataTable->scripts() }}--}}
<script src="{{url('assets/datatables/jquery.dataTables.min.js')}}"></script>
<script src="{{url('assets/datatables/dataTables.bootstrap5.min.js')}}"></script>

<script>
    $(function() {
        window.LaravelDataTables = window.LaravelDataTables || {};
        window.LaravelDataTables["menu-table"] = $("#menu-table").DataTable({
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
                "url": "{{url('konfigurasi/menu')}}",
                "type": "GET",
                "data": function(data) {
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
                "data": "DT_RowIndex",
                "name": "DT_RowIndex",
                "title": "No",
                "orderable": false,
                "searchable": false,
                "className": "text-center"
            }, {
                "data": "name",
                "name": "name",
                "title": "Name",
                "orderable": true,
                "searchable": true
            }, {
                "data": "url",
                "name": "url",
                "title": "url",
                "orderable": true,
                "searchable": true
            }, {
                "data": "sort",
                "name": "sort",
                "title": "Order",
                "orderable": true,
                "searchable": true,
                "className": "text-center"

            }, {
                "data": "menu_heading",
                "name": "menu_heading",
                "title": "Menu Heading",
                "orderable": true,
                "searchable": true,
                "className": "text-center"

            }, {
                "data": "action",
                "name": "action",
                "title": "Action",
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
    jQuery(document).ready(function() {
        $('#modalAction').modal({
            backdrop: 'static',
            keyboard: false
        })
        $("#parentMenu").select2({
            placeholder: "Pilih Parent Menu...",
            allowClear: true,
            tags: true,
            dropdownParent: $("#modalAction")
        });

        $('#tambah').on('click', function() {
            handleClearForm();
        });

        function handleClearForm() {
            $('#formku').each(function() {
                this.reset();
            });
            $('#mode_form').val('Tambah');
            $("#parentMenu").val('').trigger('change')
            $('input[name=tglBTN]').prop('checked', false);
        }

        $('#saveBtn').on('click', function() {

            var is_error = false;
            var reason = '';
            var fill_data = new FormData();
            fill_data.append('mode_form', $('#mode_form').val());
            fill_data.append('id_menu', $('#id_menu').val());
            fill_data.append('nama', $('#nama').val());
            fill_data.append('urlMenu', $('#urlMenu').val());
            fill_data.append('iconMenu', $('#iconMenu').val());
            fill_data.append('parentMenu', $('#parentMenu').val());
            fill_data.append('indexMenu', $('#indexMenu').val());
            fill_data.append('headingMenu', $('#headingMenu').val());
            // fill_data.append('akses', $('#akses').val())

            // fill_data.append('profil_foto', $('#profil_foto').prop('files')[0]);
            var is_public = false;
            if ($('#is_public').is(":checked")) is_public = true;
            fill_data.append('is_public', is_public);


            if ($('#nama').val() === '' || $('#nama').val() === null) {
                is_error = true;
                toastr.error('Nama Menu Tidak Boleh Kosong');
            }
            if ($('#urlMenu').val() === '' || $('#urlMenu').val() === null) {
                is_error = true;
                toastr.error('Nama URL Menu Tidak Boleh Kosong');
            }


            if (!is_error) {
                $.ajax({
                    method: 'POST',
                    url: "{{url('konfigurasi/menu ')}}",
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
                            toastr.success(data.msgServer);
                            $('#modalAction').modal('hide');
                            $('#menu-table').DataTable().ajax.reload();
                            $('#parentMenu').trigger('change');
                        } else {
                            toastr.error(data.msgServer);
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
                url: `{{ url('konfigurasi/menu/') }}/${id}/edit`,
                //  data: {'id': id},
                success: function(res) {
                    console.log(res);
                    $('#modelHeading').html("Ubah Data");
                    $('#modalAction').modal('show');
                    $('#mode_form').val('Ubah');
                    $('#id_menu').val(res.id);
                    $('#nama').val(res.name);
                    $('#urlMenu').val(res.url);
                    $('#iconMenu').val(res.icon);
                    $('select[name="parentMenu"]').val(res.main_menu).trigger("change");
                    $('#indexMenu').val(res.sort);
                    $('#headingMenu').val(res.menu_heading);
                }
            })


        });

        $('body').on('click', '.delete', function() {
            let data = $(this).data()

            Swal.fire({
                title: 'Apakah Kamu Yakin?',
                text: "ingin menghapus role " + data.name,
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
                        url: `{{url('konfigurasi/menu/')}}/${data.id}`,
                        type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content') // CSRF protection
                        },
                        success: function(data) {
                            if (data.success === true) {
                                toastr.success(data.msgServer);
                                $('#menu-table').dataTable().fnClearTable();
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
</script>


@endpush