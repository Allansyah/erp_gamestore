@extends('layouts.main')

@push('css')
    <link href="{{url('assets/datatables/dataTables.bootstrap5.min.css')}}" rel="stylesheet" type="text/css"/>

@endpush


@section('content')
    <div class="card card-docs flex-row-fluid mb-2">
        <!--begin::Card Body-->
        <div class="card-body fs-6 py-15 px-10 text-gray-700">
            <!--begin::Datatable-->
            <div class="table-responsive">
                <table id="aksesrole-table" class="table align-middle table-row-bordered fs-6 gy-5">

                </table>
            </div>
        </div>

        <div class="modal fade" id="modalAction">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title" id="modelHeading">Edit Role Akses</h3>

                        <!--begin::Close-->
                        <div class="btn btn-sm btn-icon btn-active-color-danger close" data-bs-dismiss="modal">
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
                            <div class="table-responsive">
                                <table class="table align-middle table-row-bordered table-row-dashed fs-6 gy-5"
                                       style="width: 100%">
                                    <thead>
                                    <tr class="text-start text-gray-400 fw-bold fs-7 text-uppercase gs-0">
                                        <th class="text-left">Menu</th>
                                        <th class="text-left">Actions</th>
                                    </tr>
                                    </thead>
                                    <tbody>

                                    @foreach(getmenus() as $menu)
                                        <tr>
                                            <td>
                                                <span class=" fs-6 text-dark fw-bold"
                                                      style="vertical-align: middle"># </span> <b>{{ $menu->name }}</b>
                                            </td>

                                            @foreach (Getpermissions($menu->url) as $permit)


                                                <td>

                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input switch" type="checkbox"
                                                               role="switch" id="switch-{{$permit->id}}"
                                                               data-id="{{$permit->id}}"
                                                               name="switch[]" value="{{$permit->id}}">
                                                        <label class="form-check-label"
                                                               for="switch-{{$permit->id}}">
                                                            {{ucfirst(explode(' ',$permit->name)[0])}}</label>
                                                    </div>

                                                </td>

                                    @endforeach



                                    @foreach ($menu->subMenu as $subMenu)
                                        <tr>
                                            <td>
                                                    <span class="ms-7 bullet bullet-dot fs-6 text-dark"
                                                          style="vertical-align: middle"> </span> {{ $subMenu->name }}
                                            </td>
                                            @foreach (Getpermissions($subMenu->url) as $permit)

                                                <td>

                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input switch" type="checkbox"
                                                               role="switch" id="switch-{{$permit->id}}"
                                                               data-id="{{$permit->id}}" value="{{$permit->id}}"
                                                               name="switch[]">
                                                        <label class="form-check-label"
                                                               for="switch-{{$permit->id}}">
                                                            {{ucfirst(explode(' ',$permit->name)[0])}}</label>
                                                    </div>

                                                </td>
                                            @endforeach
                                        </tr>
                                        @endforeach
                                        </tr>
                                    @endforeach
                                    </tbody>

                                </table>
                            </div>
                        </form>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger close" data-bs-dismiss="modal">Close</button>
                        {{-- <button type="button" class="btn btn-primary" id="saveBtn">Save changes</button> --}}
                    </div>
                </div>
            </div>
        </div>
        <!--end::Card Body-->
    </div>
@endsection

@push('js')
    <script src="{{url('assets/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{url('assets/datatables/dataTables.bootstrap5.min.js')}}"></script>
    <script type="text/javascript">$(function () {
            window.LaravelDataTables = window.LaravelDataTables || {};
            window.LaravelDataTables["aksesrole-table"] = $("#aksesrole-table").DataTable({
                "serverSide": true,
                "processing": true,
                language: {
                    'paginate': {
                        'previous': '<span class="fas fa-angle-double-left"></span>',
                        'next': '<span class="fas fa-angle-double-right"></span>'
                    }
                },
                "lengthMenu": [
                    [5, 10, 15, 25, -1],
                    [5, 10, 15, 25, "All"]
                ],
                "ajax": {
                    "url": "{{url('konfigurasi/akses-role')}}",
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
                "searchDelay": 1000,
                "order": [[1, "desc"]],
                "select": {"style": "single"}
            });
        });
    </script>

    <script>

        jQuery(document).ready(function () {

            $('#modalAction').modal({backdrop: 'static', keyboard: false})

            $(".switch").on('change', function () {
                var id = '';
                if ($(this).is(':checked')) {
                    switchStatus = $(this).is(':checked');
                    id = $(this).attr('data-id');
                    // alert(switchStatus);
                    console.log(id)

                    var is_error = false;
                    var reason = '';
                    var fill_data = new FormData();
                    fill_data.append('mode_form', $('#mode_form').val());
                    fill_data.append('id_role', $('#id_role').val());
                    fill_data.append('permit', id);
                    var is_public = false;
                    if ($('#is_public').is(":checked")) is_public = true;
                    fill_data.append('is_public', is_public);
                    if (!is_error) {
                        $.ajax({
                            method: 'POST',
                            url: '{{url('konfigurasi/akses-role')}}',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),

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
                                    // $('#modalAction').modal('hide');
                                    // $('#role-table').DataTable().ajax.reload();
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
                    // To verify
                } else {
                    switchStatus = $(this).is(':checked');
                    id = $(this).attr('data-id');
                    // alert(switchStatus);
                    console.log(id)
                    // To verify
                    $.ajax({
                        method: 'DELETE',
                        dataType: 'json',
                        url: `{{url('konfigurasi/akses-role/')}}/${id}`,
                        type: 'DELETE', // Use 'DELETE' if your route supports it, otherwise use 'POST'
                        data: {
                            'role': $('#id_role').val(),
                            _token: $('meta[name="csrf-token"]').attr('content') // CSRF protection
                        },
                        success: function (data) {
                            if (data.success === true) {
                                toastr.success(data.msgServer);
                                // $('#role-table').dataTable().fnClearTable();
                            } else {
                                toastr.warning(data.msgServer);
                            }
                        },
                        fail: function (e) {
                            toastr.error(e);
                        }
                    });
                }
            });

            $('body').on('click', '.edit', function () {
                let id = $(this).data('id')
                var values = $("input[name='switch[]']").map(function () {
                    return $(this).data('id')
                }).get();
                values.sort(function (a, b) {
                    return a - b;
                });
                $.ajax({
                    method: 'get',
                    url: `{{ url('konfigurasi/akses-role') }}/${id}/edit`,
                    //  data: {'id': id},
                    success: function (res) {
                        $('#modalAction').modal('show');
                        $('#id_role').val(res.roleid);
                        if (res.role.length > 0) {
                            var i;
                            for (i = 0; i < res.role.length; i++) {
                                $('input[type="checkbox"][value="' + res.role[i].permission_id + '"]').attr("checked", true);
                            }
                        } else {
                            $('input[type="checkbox"]').attr("checked", false);
                        }
                    }
                })
            });

            $('body').on('click', '.close', function () {
                $.ajax({
                    method: 'get',
                    url: `{{ url('clear-cache') }}`,
                    //  data: {'id': id},
                    success: function (res) {
                       location.reload();
                    }
                })
              
            });

           
        });
    </script>


@endpush
