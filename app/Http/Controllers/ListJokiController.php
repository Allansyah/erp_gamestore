<?php

namespace App\Http\Controllers;

use App\DataTables\ListJokiDataTable;
use App\Models\ListJoki;
use App\Models\KategoriGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ListJokiController extends Controller
{
    public function index(ListJokiDataTable $dataTable)
    {
        Gate::authorize('read joki/master-joki');
        $title = "Master List Joki";
        $games = KategoriGame::where('is_active', 1)->get();

        return $dataTable->render('master.mater-joki.list-akun-joki', compact('title', 'games'));
    }

    public function store(Request $request)
    {
        $creating = $request->input('mode_form') === 'Tambah';
        Gate::authorize($creating ? 'create joki/master-joki' : 'update joki/master-joki');

        $data = $request->validate([
            'game_id' => 'required|integer|exists:kategori_game,id',
            'judul' => 'required|string|max:255',
            'harga' => 'required|integer|min:0',
            'estimasi_waktu' => 'nullable|string|max:255',
            'package_requirement' => 'nullable|string|max:255',
            'package_target' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'status' => 'sometimes|in:ready,proses,selesai,batal',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);
        unset($data['image']);
        $data['is_active'] = $request->has('is_active');
        $joki = $creating ? new ListJoki : ListJoki::findOrFail($request->input('id'));

        // Handle upload gambar
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('master-joki', $filename, 'public');
            $data['image'] = $path;
        }

        if (! $creating && $request->hasFile('image') && $joki->image) {
            $joki->deleteImage();
        }

        $joki->fill($data)->save();

        return response()->json([
            'success' => true,
            'message' => $creating ? 'List Joki berhasil ditambahkan' : 'List Joki berhasil diupdate',
        ]);
    }

    public function edit($id)
    {
        Gate::authorize('update joki/master-joki');

        $joki = ListJoki::findOrFail($id);
        return response()->json($joki);
    }

    public function destroy($id)
    {
        Gate::authorize('delete joki/master-joki');

        $joki = ListJoki::findOrFail($id);

        // Hapus file gambar
        $joki->deleteImage();

        $joki->forceDelete();

        return response()->json(['success' => true, 'message' => 'Data berhasil dihapus permanen']);
    }

    // Optional: Method untuk menghapus gambar saja
    public function deleteImage($id)
    {
        Gate::authorize('update joki/master-joki');

        $joki = ListJoki::findOrFail($id);
        $joki->deleteImage();
        $joki->update(['image' => null]);

        return response()->json(['success' => true, 'message' => 'Gambar berhasil dihapus']);
    }
}
