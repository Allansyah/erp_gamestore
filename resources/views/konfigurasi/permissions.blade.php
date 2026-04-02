@extends('layouts.main')

@push('css')
    <link href="{{url('assets/datatables/dataTables.bootstrap5.min.css')}}" rel="stylesheet" type="text/css"/>

@endpush

@section('btnTambah')
    @can('create konfigurasi/permissions')
        <div class="card-toolbar">
            <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal"
               data-bs-target="#modalAction" id="tambah"><i class="fas fa-user-plus"></i> Tambah Permissions
            </a>
        </div>
    @endcan
@endsection

@section('content')
    <div class="card card-docs flex-row-fluid mb-2">
        <!--begin::Card Body-->
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <!--begin::Datatable-->
            <div class="table-responsive">
                <table id="permissions-table" class="table align-middle table-row-bordered table-striped fs-6 gy-5">

                </table>
            </div>
        </div>

        <div class="modal fade" id="modalAction">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title" id="modelHeading">Tambah Permissions</h3>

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
                            <input type="hidden" name="id_role" id="id_role" value="">
                            <div class="col-md-12 row">
                                <div class="form-group col-md-6 mb-2">
                                    <label for="nama" class="form-label col-md-12">Permissions Name</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           id="nama" name="nama">
                                </div>

                                <div class="form-group col-md-6 mb-2">
                                    <label for="guardName" class="form-label col-md-12">Guard</label>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           id="guardName" name="guardName" value="web">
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

    <script type="text/javascript">$(function () {
            window.LaravelDataTables = window.LaravelDataTables || {};
            window.LaravelDataTables["permissions-table"] = $("#permissions-table").DataTable({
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
                    "url": "{{url('konfigurasi/permissions')}}",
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
                    "searchable": true,
                    "className": "text-left"
                }, {
                    "data": "created_at",
                    "name": "created_at",
                    "title": "Created At",
                    "orderable": true,
                    "searchable": true
                }, {
                    "data": "updated_at",
                    "name": "updated_at",
                    "title": "Updated At",
                    "orderable": true,
                    "searchable": true
                }, {
                    "data": "action",
                    "name": "action",
                    "title": "Action",
                    "orderable": false,
                    "searchable": false,
                    "width": 100,
                    "className": "text-center"
                }],
                "order": [[1, "desc"]],
                "select": {"style": "single"},
                "buttons": [{"extend": "excel"}, {"extend": "csv"}, {"extend": "pdf"}, {"extend": "print"}, {"extend": "reset"}, {"extend": "reload"}]
            });
        });</script>


    <script>

        jQuery(document).ready(function () {
            $('#modalAction').modal({backdrop: 'static', keyboard: false})

            $('#tambah').on('click', function () {
                handleClearForm();
            });

            function handleClearForm() {
                $('#formku').each(function () {
                    this.reset();

                });
                $('#mode_form').val('Tambah');
                $('input[name=tglBTN]').prop('checked', false);
            }

            $('#saveBtn').on('click', function () {

                var is_error = false;
                var reason = '';
                var fill_data = new FormData();
                fill_data.append('mode_form', $('#mode_form').val());
                fill_data.append('id_role', $('#id_role').val());
                fill_data.append('nama', $('#nama').val());
                fill_data.append('guard', $('#guardName').val());
                // fill_data.append('akses', $('#akses').val())

                // fill_data.append('profil_foto', $('#profil_foto').prop('files')[0]);
                var is_public = false;
                if ($('#is_public').is(":checked")) is_public = true;
                fill_data.append('is_public', is_public);


                if ($('#nama').val() === '' || $('#nama').val() === null) {
                    is_error = true;
                    toastr.error('Nama Role Tidak Boleh Kosong');
                }


                if (!is_error) {
                    $.ajax({
                        method: 'POST',
                        url: '{{url('konfigurasi/permissions')}}',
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
                                $('#permissions-table').DataTable().ajax.reload();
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

            $('body').on('click', '.edit', function () {
                let id = $(this).data('id')
                $.ajax({
                    method: 'get',
                    url: `{{ url('konfigurasi/permissions/') }}/${id}/edit`,
                    //  data: {'id': id},
                    success: function (res) {
                        console.log(res);
                        $('#modelHeading').html("Ubah Data");
                        $('#modalAction').modal('show');
                        $('#mode_form').val('Ubah');
                        $('#id_role').val(res.id);
                        $('#nama').val(res.name);
                        $('#guardName').val(res.guard_name);
                    }
                })


            });

            $('body').on('click', '.delete', function () {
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
                            url: `{{url('konfigurasi/permissions/')}}/${data.id}`,
                            type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content') // CSRF protection
                            },
                            success: function (data) {
                                if (data.success === true) {
                                    toastr.success(data.msgServer);
                                    $('#permissions-table').dataTable().fnClearTable();
                                } else {
                                    toastr.warning(data.msgServer);
                                }
                            },
                            fail: function (e) {
                                toastr.error(e);
                            }
                        });

                    }
                })


            });
        });


    </script>


@endpush
