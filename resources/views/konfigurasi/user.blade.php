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
@can('create konfigurasi/permissions')
<div class="card-toolbar">
    <a href="#" class="btn btn-sm fw-bold btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#modalAction"
        id="tambah"><i class="fas fa-user-plus"></i> Tambah User </a>
</div>
@endcan
@endsection

@section('content')
<div class="card card-docs flex-row-fluid mb-2">

    <!--begin::Card Body-->
    <div class="card-body fs-6 py-15 px-10 text-gray-700">
        <!--begin::Datatable-->
        <div class="table-responsive">
            <table id="user-table" class="table align-middle table-row-bordered fs-6 gy-5">

            </table>
        </div>
    </div>

    <div class="modal fade" id="modalAction" data-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="modelHeading">Tambah User</h3>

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
                        <input type="hidden" name="id_user" id="id_user" value="">
                        <div class="col-md-12 row">
                            <div class="form-group col-md-6 mb-2">
                                <label for="nama" class="form-label col-md-12">Full Name</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                    id="nama" name="nama">
                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label for="urlMenu" class="form-label col-md-12">Email</label>
                                <input class="form-control col-md-12" type="email" data-kt-autosize="true"
                                    id="email" name="email">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="iconMenu" class="form-label col-md-12">Phone Number</label>
                                <input class="form-control col-md-12" type="tel" data-kt-autosize="true"
                                    id="phone" name="phone">
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="" class="form-label col-md-12">Password</label>
                                <div class="input-group">
                                    <input class="form-control col-md-12" type="password" data-kt-autosize="true"
                                        id="password" name="password"
                                        placeholder="&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;"
                                        disabled="disabled">
                                    <span toggle="#password"
                                        class="input-group-text fa fa-eye field-icon toggle-password"
                                        style="color: #757575"></span>

                                </div>
                                <input type="checkbox" class="form-check-input mt-1" id="checkme" /> <span
                                    class="form-check-label">Check to enter/reset the password</span>

                            </div>


                            <div class="form-group col-md-6 mb-2">
                                <label for="userRole" class="form-label col-md-12">User Role</label>
                                <select name="userRole" id="userRole" class="form-control">
                                    <option></option>
                                    @foreach ($role as $roleUser)
                                    <option value="{{ $roleUser->id }}">{{ $roleUser->name }}</option>
                                    @endforeach

                                </select>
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
{{-- {{ $dataTable->scripts() }} --}}
<script src="{{ url('assets/datatables/jquery.dataTables.min.js') }}"></script>
<script src="{{ url('assets/datatables/dataTables.bootstrap5.min.js') }}"></script>

<script>
    $(function() {
        window.LaravelDataTables = window.LaravelDataTables || {};
        window.LaravelDataTables["user-table"] = $("#user-table").DataTable({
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
                "url": "{{ url('konfigurasi/user') }}",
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
                "name": "DT_RowIndex",
                "title": "No",
                "orderable": false,
                "searchable": false,
                "className": "text-center"
            }, {
                "data": "name",
                "name": "name",
                "title": "Nama Lengkap",
                "orderable": true,
                "searchable": true
            }, {
                "data": "name",
                "name": "username",
                "title": "Username",
                "orderable": true,
                "searchable": true
            }, {
                "data": "email",
                "name": "email",
                "title": "Email",
                "orderable": true,
                "searchable": true
            }, {
                "data": "phone",
                "name": "phone",
                "title": "Phone",
                "orderable": true,
                "searchable": true
            }, {
                "data": "role",
                "name": "role",
                "title": "Role",
                "orderable": true,
                "searchable": true
            }, {
                "data": "status",
                "name": "status",
                "title": "Status",
                "orderable": false,
                "searchable": false,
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
    var switchStatus = false;
    jQuery(document).ready(function() {
        $('#modalAction').modal({
            backdrop: 'static',
            keyboard: false
        })

        $('#userRole').select2({
            placeholder: "Pilih Role User...",
            allowClear: true,
            dropdownParent: $("#modalAction")
        });

        $('#tambah').on('click', function() {
            handleClearForm();
        });

        $("#tglBTN").on('change', function() {
            let status = $(this).is(':checked') ? "active" : "inactive";
            $(this).val(status);

            console.log("toggle:", status);
        });


        function handleClearForm() {
            $('#formku').each(function() {
                this.reset();

            });
            $('#mode_form').val('Tambah');
            $('#tglBTN')
                .prop('checked', false)
                .val('inactive'); // reset ke default
        }

        $("input:checkbox").click(function() {
            $('input[name="password"]').attr("disabled", !this.checked);
        });
        $(".toggle-password").click(function() {

            $(this).toggleClass("fa-eye fa-eye-slash");
            var input = $($(this).attr("toggle"));
            if (input.attr("type") == "password") {
                input.attr("type", "text");
            } else {
                input.attr("type", "password");
            }
        });

        $('#saveBtn').on('click', function() {

            var is_error = false;
            var reason = '';
            var fill_data = new FormData();
            fill_data.append('mode_form', $('#mode_form').val());
            fill_data.append('id_user', $('#id_user').val());
            fill_data.append('nama', $('#nama').val());
            fill_data.append('password', $('#password').val());
            fill_data.append('email', $('#email').val());
            fill_data.append('phone', $('#phone').val());
            fill_data.append('userRole', $('#userRole').val());
            fill_data.append('toggle', $('#tglBTN').val());
            // fill_data.append('akses', $('#akses').val())

            // fill_data.append('profil_foto', $('#profil_foto').prop('files')[0]);
            var is_public = false;
            if ($('#is_public').is(":checked")) is_public = true;
            fill_data.append('is_public', is_public);


            if ($('#nama').val() === '' || $('#nama').val() === null) {
                is_error = true;
                toastr.error('Nama Lengkap Tidak Boleh Kosong');
            }

            if ($('#email').val() === '' || $('#email').val() === null) {
                is_error = true;
                toastr.error('Email Tidak Boleh Kosong');
            }
            if ($('#phone').val() === '' || $('#phone').val() === null) {
                is_error = true;
                toastr.error('No.phone Tidak Boleh Kosong');
            }
            if ($('#userRole').val() === '' || $('#userRole').val() === null) {
                is_error = true;
                toastr.error('Role User Tidak Boleh Kosong');
            }


            if (!is_error) {
                $.ajax({
                    method: 'POST',
                    url: "{{ url('konfigurasi/user') }}",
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
                            $('#user-table').DataTable().ajax.reload();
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
                url: `{{ url('konfigurasi/user/') }}/${id}/edit`,
                //  data: {'id': id},
                success: function(res) {
                    $('#modelHeading').html("Ubah Data");
                    $('#modalAction').modal('show');
                    $('#mode_form').val('Ubah');
                    $('#id_user').val(res.id);
                    $('#nama').val(res.name);
                    $('#username').val(res.username);
                    $('#email').val(res.email);
                    $('#phone').val(res.phone);
                    // $('select[name="userRole"]').val(res.roles[0].id).trigger("change");

                    const roleId = String(res.roles[0].id);
                    console.log("Role ID:", roleId);

                    let roleSelect = $('select[name="userRole"]');

                    // cek apakah role ada di dropdown
                    if (roleSelect.find(`option[value="${roleId}"]`).length > 0) {
                        roleSelect.val(roleId).trigger('change');
                    } else {
                        console.warn("⚠ Role ID tidak ditemukan di dropdown:", roleId);
                    }
                    var isActive = res.status === "active";

                    $('#tglBTN')
                        .prop('checked', isActive)
                        .val(isActive ? "active" : "inactive")
                        .trigger('change');
                }
            })


        });

        $('body').on('click', '.delete', function() {
            let data = $(this).data()

            Swal.fire({
                title: 'Apakah Kamu Yakin?',
                text: "ingin menghapus user " + data.name,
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
                        url: `{{ url('konfigurasi/user/') }}/${data.id}`,
                        type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                        data: {
                            _token: $('meta[name="csrf-token"]').attr(
                                'content') // CSRF protection
                        },
                        success: function(data) {
                            if (data.success === true) {
                                toastr.success(data.msgServer);
                                $('#user-table').dataTable().fnClearTable();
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