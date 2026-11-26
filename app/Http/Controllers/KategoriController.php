<?php

namespace App\Http\Controllers;

use App\DataTables\KategoriDataTable;
use App\Models\KategoriProduk;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(KategoriDataTable $datatable)
    {
        Gate::authorize('read master/kategori-produk');
        $title = "Kategori Produk";
        return $datatable->render('master.kategori-produk', compact('title'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create master/kategori-produk');

        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize(($request->mode_form === 'Ubah' ? 'update ' : 'create ') . 'master/kategori-produk');

        $error = "";
        $data['name'] = ($request->nama != "") ? $request->nama : "";
        $data['slug'] = ($request->slug != "") ? $request->slug : "";
        $data['description'] = ($request->deskripsi != NULL) ? $request->deskripsi : NULL;
        $data['is_active'] = ($request->toggle != 0) ? $request->toggle : 0;
        $id = $request->id_kategori;
        $mode_form = ($request->mode_form != "") ? $request->mode_form : "";


        if ($mode_form == "Tambah") {
            if (KategoriProduk::where('name', '=', $data['name'])->count() == 0) {
                KategoriProduk::Create($data);
                return response()->json([
                    'success' => true,
                    'message' => 'Kategori Produk berhasil ditambahkan',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori Produk Sudah Ada',
                ]);
            }
        } else if ($mode_form == "Ubah") {
            if (KategoriProduk::where('id', '=', $id)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                KategoriProduk::find($id)->update($data);;
                return response()->json([
                    'success' => true,
                    'message' => 'Kategori Produk berhasil diperbarui',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori Produk tidak ditemukan',
                ]);
            }
        }

        echo json_encode($return);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        Gate::authorize('read master/kategori-produk');

        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Gate::authorize('update master/kategori-produk');

        $kategori = KategoriProduk::find($id);
        return response()->json($kategori);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Gate::authorize('update master/kategori-produk');

        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Gate::authorize('delete master/kategori-produk');

        KategoriProduk::find($id)->delete();
        if (response() === false) {
            $return["msgServer"] = "Data Kategori Produk Gagal Dihapus.";
            $return["success"] = false;
        } else {
            $return["msgServer"] = "Data Kategori Produk Berhasil Dihapus";
            $return["success"] = true;
        }
        echo json_encode($return);
    }
}
