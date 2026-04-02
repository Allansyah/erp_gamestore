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

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 10px;
            text-align: left;
            vertical-align: middle;
            font-weight: bold;
        }

        td i {
            vertical-align: middle; /* Jika ada ikon dalam tabel, pastikan sejajar */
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
                    <div class="col-md-4">
                        <div class="form-group col-md-12 mb-2">
                            <label for="nomor" class="form-label fs-7 col-md-12 required ">No. Pesanan</label>
                            <input class="form-control form-control-solid col-md-12" type="text" data-kt-autosize="true"
                                   id="nomor" name="nomor" value="{{$noPesanan}}" readonly>
                        </div>

                        <div class="form-group col-md-12 mb-2">
                            <label for="tgl_transaksi" class="form-label fs-7 col-md-12 required ">Tgl Transaksi</label>
                            <input class="form-control col-md-12" type="date" data-kt-autosize="true"
                                   id="tgl_transaksi" name="tgl_transaksi" min="">
                        </div>


                    </div>
                    <div class="col-md-4">
                        <div class="form-group col-md-12 mb-2">
                            <label for="pemesan" class="form-label fs-7 col-md-12 required ">Dibuat Oleh</label>
                            <input class="form-control form-control-solid col-md-12" type="text" data-kt-autosize="true"
                                   id="pemesan" name="pemesan" placeholder="" value="{{$detailUser->name}}" readonly>
                        </div>

                        <div class="form-group col-md-12 mb-2">
                            <label for="supplier" class="form-label fs-7 col-md-12 required ">Supplier</label>
                            <select name="supplier" id="supplier" class="form-control">
                                <option></option>
                                @foreach ($supplier as $val)
                                    <option value="{{ $val->id }}">{{ $val->name }}</option>
                                @endforeach

                            </select>
                        </div>


                    </div>
                    <div class="col-md-4">
                        <div class="form-group col-md-12 mb-2">
                            <label for="kategori" class="form-label fs-7 col-md-12 required ">Keterangan</label>
                            <textarea class="form-control col-md-12" style="resize:none;height: 120px;"
                                      type="text"></textarea>

                        </div>

                    </div>
                </div>

            </form>
        </div>


        <!--end::Card Body-->
    </div>

    <div class="card card-docs flex-row-fluid mb-2">

        <div class="card-body fs-6 px-10 text-gray-700">
            <hr class="mb-7">
            <div class="row align-items-center">
                <div class="col-md-10">
                    <h3 class="card-title">Daftar Pesanan</h3>
                </div>
                <div class="col-md-2 text-end">
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal"
                            data-bs-target="#modal-produk" id="tambah">
                        <i class="fas fa-cart-plus text-white"></i> Tambah Produk
                    </button>
                </div>
            </div>

            <hr class="mb-5">
            <div class="table-responsive-xl">
                <table class="table align-middle table-row-bordered fs-6 gy-5">
                    <thead>
                    <tr>
                        <th>Nama Produk</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Sub Total</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                    </thead>
                    <tbody id="tabel_produk"></tbody>
                    <tfoot>
                    <tr>
                        <td colspan="3" class="text-end fw-bold fs-5">TOTAL HARGA</td>
                        <td id="total_harga" class="fw-bold fs-5">0</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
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
                    <form class="form-horizontal" action="#" id="form_produk" name="form_produk">
                        <input type="hidden" class="form-control" id="mode_form" name="mode_form"
                               value="Tambah">
                        <input type="hidden" name="id_produk" id="id_produk" value="">
                        <div class="col-md-12 row">


                            <div class="form-group mb-7">
                                <label for="nama" class="form-label col-md-12 required ">Pilih Produk</label>
                                <select id="pilih_produk" name="pilih_produk" class="form-control">
                                </select>

                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label for="jumlah" class="form-label col-md-12 required ">Qty</label>
                                <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                       id="jumlah" name="jumlah">
                            </div>
                            <div class="form-group col-md-6 mb-2">
                                <label for="harga" class="form-label col-md-12 required">Harga Satuan</label>
                                <div class="input-group mb-5">
                                    <span class="input-group-text" id="basic-addon1">Rp.</span>
                                    <input class="form-control col-md-12" type="text" data-kt-autosize="true"
                                           autocomplete="off"
                                           id="harga" name="harga">
                                </div>

                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="stok" class="form-label col-md-12">Sub Total</label>
                                <div class="input-group mb-5 mt-9 ">
                                    <span class="input-group-text" id="basic-addon1">Rp.</span>
                                    <input class="form-control form-control-solid col-md-12" type="text"
                                           data-kt-autosize="true"
                                           autocomplete="off"
                                           id="stok" name="stok">
                                </div>
                            </div>

                            <div class="form-group col-md-6 mb-2">
                                <label for="discount" class="form-label col-md-12 required">Discount</label>

                                <!-- Pilihan tipe diskon -->
                                <div class="d-flex gap-3 mb-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="discount_type" id="discount_rp" value="rp" checked>
                                        <label class="form-check-label" for="discount_rp">Rp</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="discount_type" id="discount_percent" value="percent">
                                        <label class="form-check-label" for="discount_percent">%</label>
                                    </div>
                                </div>

                                <!-- Input Diskon -->
                                <div class="input-group mb-2">
                                    <span class="input-group-text" id="discount_prefix">Rp.</span>
                                    <input class="form-control" type="text" id="discount" name="discount">
                                </div>
                            </div>


                            <div class="form-group mb-2">
                                <label for="stok" class="form-label col-md-12">Total</label>
                                <div class="input-group mb-5">
                                    <span class="input-group-text" id="basic-addon1">Rp.</span>
                                    <input class="form-control form-control-solid col-md-12" type="text"
                                           data-kt-autosize="true"
                                           autocomplete="off"
                                           id="total" name="total">
                                </div>
                            </div>


                        </div>
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="tambah_produk">Save changes</button>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('js')
    {{--    {{ $dataTable->scripts() }}--}}
    <script src="{{url('assets/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{url('assets/datatables/dataTables.bootstrap5.min.js')}}"></script>



    <script>
        let tempProduk = [];
        jQuery(document).ready(function () {

            $("input[name='discount_type']").change(function () {
                if ($("#discount_percent").is(":checked")) {
                    $("#discount_prefix").text("%"); // Ubah ke Persentase
                } else {
                    $("#discount_prefix").text("Rp."); // Ubah ke Rupiah
                }
            });

            $("#supplier").select2({
                placeholder: "Pilih Supplier...",
                allowClear: !0,
                tags: true
            });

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
            $('#nama').on('keyup', function () {
                var title = $(this).val();

                var slug = slugify(title, {
                    lower: true
                });
                $('#slug').val(slug);

            });
            $("#pilih_produk").select2({
                placeholder: "Pilih Produk",
                allowClear: !0,
                tags: false,
                dropdownParent: $("#modal-produk"),
                ajax: {
                    url: "{{ route('produk.list') }}", // Route API untuk ambil produk
                    dataType: "json",
                    delay: 250,
                    data: function (params) {
                        return {
                            search: params.term // Pencarian berdasarkan input user
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: $.map(data, function (item) {
                                return {
                                    id: item.id,
                                    text: item.name,
                                    image: item.image_url // Pastikan API mengembalikan URL gambar
                                };
                            })
                        };
                    },
                    cache: true
                },
                templateResult: formatProduk,
                templateSelection: formatProdukSelection
            });

            $('#tambah').on('click', function () {
                handleClearForm();
            });

            function handleClearForm() {
                $('#form_produk').each(function () {
                    this.reset();
                });
                $('#mode_form').val('Tambah');
                $("#pilih_produk").val(null).trigger('change');
            }

            $("#harga").on("keyup", function () {
                let harga = $(this).val().replace(/\D/g, ""); // Hanya angka
                $(this).val(formatRupiah(harga));
                hitungSubTotal();
            });

            $("#jumlah").on("keyup", function () {
                hitungSubTotal();
            });

            $("#tambah_produk").on("click", function () {
                let id = $("#pilih_produk").val();
                let nama = $("#pilih_produk option:selected").text();
                let jumlah = parseFloat($("#jumlah").val()) || 0;
                let harga = parseFloat($("#harga").val().replace(/\D/g, "")) || 0; // Ambil harga dalam angka asli
                let subTotal = jumlah * harga;

                if (!id || jumlah <= 0) {
                    alert("Pilih produk dan masukkan jumlah!");
                    return;
                }

                // Tambahkan ke array temp
                tempProduk.push({ id, nama, jumlah, harga, subTotal });

                // Render ulang tabel
                renderTabelProduk();
                hitungTotalHarga();
            });
            $("#discount, input[name='discount_type']").on("input change", hitungTotal);

        });

        document.addEventListener("DOMContentLoaded", function () {
            let today = new Date().toISOString().split('T')[0]; // Format YYYY-MM-DD
            document.getElementById("tgl_transaksi").setAttribute("min", today);
        });

        function formatProduk(item) {
            if (!item.id) return item.text;
            var $item = $(
                '<div style="display: flex; align-items: center;">' +
                '<img src="' + item.image + '" style="width: 40px; height: 40px; margin-right: 10px; border-radius: 5px;">' +
                '<span>' + item.text + '</span>' +
                '</div>'
            );
            return $item;
        }

        function formatProdukSelection(item) {
            return item.text;
        }

        function hitungSubTotal() {
            let jumlah = parseFloat($("#jumlah").val()) || 0;
            let harga = parseFloat($("#harga").val().replace(/\D/g, "")) || 0;
            let subTotal = jumlah * harga;

            $("#stok").val(formatRupiah(subTotal.toString())); // Format hasil
        }

        function hitungTotal() {
            let subTotal = parseFloat($("#stok").val().replace(/\D/g, "")) || 0;
            let discount = parseFloat($("#discount").val().replace(/\D/g, "")) || 0;
            let discountType = $("input[name='discount_type']:checked").val();

            let total = subTotal;

            if (discount > 0) {
                if (discountType === "percent") {
                    total -= (subTotal * discount) / 100;
                } else {
                    total -= discount;
                }
            }

            $("#total").val(formatRupiah(total.toString())); // Update total
        }

        function formatRupiah(angka) {
            return angka.replace(/\B(?=(\d{3})+(?!\d))/g, "."); // Format 10.000
        }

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

        function renderTabelProduk() {
            let html = "";
            tempProduk.forEach((p, index) => {
                html += `
            <tr>
                <td>${p.nama}</td>
                <td>${p.jumlah}</td>
                <td>${formatRupiah(p.harga.toString())}</td> <!-- Tampilkan harga dalam format 9.000 -->
                <td>${formatRupiah(p.subTotal.toString())}</td> <!-- Sub Total dalam format 90.000 -->
                <td>${formatRupiah(p.Total.toString())}</td> <!-- Sub Total dalam format 90.000 -->
                <td><button class="btn btn-icon btn-sm hapus-produk" data-index="${index}"><i class="fas fa-trash-can text-danger"></i> </button></td>
            </tr>`;
            });
            $('#modal-produk').modal('hide');
            $("#tabel_produk").html(html);
        }

        function hitungTotalHarga() {
            let total = tempProduk.reduce((sum, item) => sum + item.subTotal, 0);
            $("#total_harga").text(formatRupiah(total.toString()));
        }
        // 7️⃣ Hapus produk dari temporary table
        $(document).on("click", ".hapus-produk", function () {
            let index = $(this).data("index");
            tempProduk.splice(index, 1); // Hapus dari array
            renderTabelProduk();
        });
    </script>


@endpush
