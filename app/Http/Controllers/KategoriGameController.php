<?php

namespace App\Http\Controllers;

use App\DataTables\KategoriGameDataTable;
use App\Models\KategoriGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KategoriGameController extends Controller
{
    public function index(KategoriGameDataTable $datatable)
    {
        Gate::authorize('read game/kategori-game');
        $title = "Kategori Game";
        return $datatable->render('master.master-game.kategori-game', compact('title'));
    }

    public function store(Request $request)
    {
        Gate::authorize(($request->mode_form === 'Ubah' ? 'update ' : 'create ') . 'game/kategori-game');

        $request->validate([
            'nama' => 'required',
            'code' => 'required',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Validasi gambar
        ]);

        $data = [
            'name'        => $request->nama,
            'code'        => $request->code,
            'description' => $request->deskripsi,
            'is_active'   => $request->toggle ?? 0,
        ];

        // HANDLE UPLOAD GAMBAR
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            // Buat nama file unik: kode_game + timestamp + ekstensi
            $fileName = Str::upper($request->code) . '_' . time() . '.' . $file->getClientOriginalExtension();

            // Simpan ke folder storage/app/public/master-game
            $file->storeAs('master-game', $fileName, 'public');
            $data['image'] = $fileName;
        }

        if ($request->mode_form === "Tambah") {
            KategoriGame::create($data);
            return response()->json(['success' => true, 'message' => 'Kategori Game ditambahkan']);
        }

        if ($request->mode_form === "Ubah") {
            $kategori = KategoriGame::find($request->id_kategori);

            // Jika edit dan ada gambar baru, hapus gambar lama
            if ($request->hasFile('image') && $kategori->image) {
                Storage::disk('public')->delete('master-game/' . $kategori->image);
            }

            $kategori->update($data);
            return response()->json(['success' => true, 'message' => 'Kategori Game diupdate']);
        }
    }

    public function edit($id)
    {
        Gate::authorize('update game/kategori-game');

        return response()->json(KategoriGame::find($id));
    }

    public function destroy($id)
    {
        Gate::authorize('delete game/kategori-game');

        $kategori = KategoriGame::find($id);

        // SEC-06: game yang akunnya pernah ditransaksikan tidak boleh dihapus (akun ikut terhapus via FK)
        if ($kategori && \App\Models\Transaction::whereIn('akun_game_id', \App\Models\AkunGame::withTrashed()->where('game_id', $kategori->id)->select('id'))->exists()) {
            return response()->json([
                'success' => false,
                'msgServer' => 'Game memiliki akun dengan riwayat transaksi dan tidak bisa dihapus. Nonaktifkan saja.',
            ], 422);
        }

        if ($kategori) {
            // Hapus file gambar dari storage saat data dihapus
            if ($kategori->image) {
                Storage::disk('public')->delete('master-game/' . $kategori->image);
            }

            $kategori->forceDelete();

            return response()->json([
                'success' => true,
                'msgServer' => 'Kategori Game berhasil dihapus permanen'
            ]);
        }

        return response()->json([
            'success' => false,
            'msgServer' => 'Data tidak ditemukan'
        ]);
    }

    // Method baru untuk menghapus gambar tanpa menghapus data
    public function deleteImage($id)
    {
        Gate::authorize('update game/kategori-game');

        $kategori = KategoriGame::find($id);
        if ($kategori && $kategori->image) {
            Storage::disk('public')->delete('master-game/' . $kategori->image);
            $kategori->update(['image' => null]);
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false], 404);
    }
}
