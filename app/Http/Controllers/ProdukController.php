<?php

namespace App\Http\Controllers;

use App\DataTables\ProdukDataTable;
use App\Models\KategoriProduk;
use App\Models\Perusahaan;
use App\Models\Produk;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
// use id;

class ProdukController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ProdukDataTable $datatable)
    {
        Gate::authorize('read master/produk');
        $title = "Daftar Produk";
        $kategori = KategoriProduk::where('is_active', 1)->orderBy('name')->get();
        $userId = auth()->id(); // Get the authenticated user's ID
        // Fetch the fakultas_id for this user
        return $datatable->render('master.list-produk', compact('title', 'kategori'));
    }

    public function listProduk(Request $request)
    {
        Gate::authorize('read master/produk');

        $search = $request->input('search');

        $produk = Produk::where('name', 'LIKE', "%{$search}%")
            ->select('id', 'name', 'image')
            ->limit(10)
            ->get();

        return response()->json($produk->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'image_url' => asset('storage/uploads/produk/' . $item->image) // Pastikan path benar
            ];
        }));
    }

    public function create()
    {
        Gate::authorize('create master/produk');
        $title = "Tambah Produk";
        return view('master.produk.create-produk', compact('title'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize(($request->mode_form === 'Ubah' ? 'update ' : 'create ') . 'master/produk');

        $error = "";
        $data['kategori_id'] = ($request->kategori != "") ? $request->kategori : "";
        $data['name'] = ($request->nama != "") ? $request->nama : "";
        $data['slug'] = ($request->slug != "") ? $request->slug : "";
        $data['barcode'] = ($request->barcode != "") ? $request->barcode : "";
        $data['quantity'] = ($request->stok != 0) ? $request->stok : 0;
        $data['is_active'] = ($request->toggle != 0) ? $request->toggle : 0;
        $clean_price = preg_replace('/[^0-9]/', '', $request->harga);
        $price = intval($clean_price);
        $data['price'] = $price;
        $id_produk = $request->id_produk;
        $mode_form = ($request->mode_form != "") ? $request->mode_form : "";
        if ($request->hasFile('image')) {
            $validator = Validator::make($request->all(), [
                'image' => 'nullable|image|mimes:jpg,jpeg,png|max:1024', // Make the image field nullable
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ]);
            }
        }

        if ($request->hasFile('image')) { // Check if the image file is present
            $image = $request->file('image');
            $imageName = uniqid() . '.' . $image->getClientOriginalExtension();
            $data['image'] = $imageName;
        }

        if ($mode_form == "Tambah") {

            if (Produk::where('name', '=', $data['name'])->count() == 0) {
                Produk::create($data); // Save the product data

                // Save the image only if it exists
                if ($request->hasFile('image')) {
                    $image->storePubliclyAs('uploads/produk', $imageName, 'public');
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Produk berhasil ditambahkan',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk Sudah Ada',
                ]);
            }
        } elseif ($mode_form == "Ubah") {
            if (Produk::where('id', '=', $id_produk)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                $product = Produk::find($id_produk);
                $product->update($data);

                if ($request->hasFile('image')) {
                    $image->storePubliclyAs('uploads/produk', $imageName, 'public');
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Produk berhasil diperbarui',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk tidak ditemukan',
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
        Gate::authorize('read master/produk');

        //
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Gate::authorize('update master/produk');

        $data['image'] = "";
        $data['kategori'] = Produk::find($id);
        if ($data['kategori']->image != NULL) {
            $data['image'] = Storage::url('uploads/produk/' . $data['kategori']->image);
        }
        //        dd($data);
        return response()->json($data);
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Gate::authorize('update master/produk');

        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Gate::authorize('delete master/produk');

        Produk::find($id)->delete();
        if (response() === false) {
            $return["message"] = "Data Produk Gagal Dihapus.";
            $return["success"] = false;
        } else {
            $return["message"] = "Data Produk Berhasil Dihapus";
            $return["success"] = true;
        }
        echo json_encode($return);
    }
}
