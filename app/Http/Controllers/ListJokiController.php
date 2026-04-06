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
        Gate::authorize('create joki/master-joki');

        $request->validate([
            'game_id' => 'required',
            'judul' => 'required|string|max:255',
            'harga' => 'required|integer',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Validasi gambar
        ]);

        $data = $request->except(['_token', 'mode_form', 'image']);
        $data['is_active'] = $request->has('is_active');

        // Handle upload gambar
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('master-joki', $filename, 'public');
            $data['image'] = $path;
        }

        if ($request->mode_form === 'Tambah') {
            ListJoki::create($data);
            $msg = 'List Joki berhasil ditambahkan';
        } else {
            $joki = ListJoki::findOrFail($request->id);

            // Hapus gambar lama jika upload gambar baru
            if ($request->hasFile('image') && $joki->image) {
                $joki->deleteImage();
            }

            $joki->update($data);
            $msg = 'List Joki berhasil diupdate';
        }

        return response()->json(['success' => true, 'message' => $msg]);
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
