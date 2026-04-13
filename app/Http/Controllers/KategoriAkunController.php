<?php

namespace App\Http\Controllers;

use App\DataTables\KategoriAkunDataTable;
use App\Models\KategoriAkun;
use App\Models\KategoriGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KategoriAkunController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(KategoriAkunDataTable $datatable)
    {
        Gate::authorize('read game/master-game-akun');

        $title = "Kategori Akun Game";
        $games = KategoriGame::where('is_active', 1)->get();

        return $datatable->render('master.master-game.type-akun-game', compact('title', 'games'));
    }





    /**
     * Store / Update
     */
    public function store(Request $request)
    {
        Gate::authorize(
            $request->mode_form === 'Tambah'
                ? 'create game/master-game-akun'
                : 'update game/master-game-akun'
        );

        // PERBAIKAN: Buat kode lebih fleksibel
        $namaTipe = $request->nama_tipe;
        $kode = '';

        // Ambil maksimal 3 huruf (bisa diatur sesuai kebutuhan)
        $words = explode(' ', $namaTipe);
        if (count($words) > 1) {
            // Jika multi word, ambil huruf pertama tiap kata
            foreach ($words as $word) {
                $kode .= strtoupper(substr($word, 0, 1));
            }
        } else {
            // Jika single word, ambil 2 huruf pertama
            $kode = strtoupper(substr($namaTipe, 0, 2));
        }

        // Batasi maksimal 3 karakter
        $kode = substr($kode, 0, 3);

        $data = [
            'game_id'       => $request->game_id,
            'nama_tipe'     => $request->nama_tipe,
            'kode_kategori' => $kode,
            'deskripsi'     => $request->deskripsi,
            'is_active'     => $request->toggle ?? 0,
        ];

        if ($request->mode_form === 'Tambah') {
            KategoriAkun::create($data);
        } else {
            KategoriAkun::findOrFail($request->id)->update($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kategori akun berhasil disimpan'
        ]);
    }
    /**
     * Edit
     */
    public function edit($id)
    {
        Gate::authorize('update game/master-game-akun');

        return response()->json(
            KategoriAkun::with('game')->findOrFail($id)
        );
    }

    /**
     * Delete
     */
    public function destroy($id)
    {
        Gate::authorize('delete game/master-game-akun');

        KategoriAkun::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'msgServer' => 'Kategori akun berhasil dihapus'
        ]);
    }
}
