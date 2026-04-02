<?php

namespace App\Http\Controllers;

use App\DataTables\AkunGameDataTable;
use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\KategoriAkun;
use App\Models\ServerGame;
use App\Models\MasterCharacter;
use App\Models\MasterSimpan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AkunGameController extends Controller
{
    public function index(AkunGameDataTable $dataTable)
    {
        Gate::authorize('read jual/my-account');

        $title = "Stock Akun Game";
        $games = KategoriGame::where('is_active', 1)->get();
        $profiles = MasterSimpan::where('is_active', 1)->get();

        return $dataTable->render('master.list-akun-game', compact('title', 'games', 'profiles'));
    }

    // API untuk ambil data berdasarkan Game ID (Dropdown Berjenjang)
    public function getGameDetails($gameId)
    {
        $types = KategoriAkun::where('game_id', $gameId)->where('is_active', 1)->get(['id', 'nama_tipe']);
        $servers = ServerGame::where('kategori_game_id', $gameId)->where('is_active', 1)->get(['id', 'name']);
        $characters = MasterCharacter::where('game_id', $gameId)->where('is_active', 1)->get(['id', 'name', 'rarity']);

        return response()->json([
            'types' => $types,
            'servers' => $servers,
            'characters' => $characters
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create jual/my-account');

        $request->validate([
            'game_id' => 'required',
            'harga_jual' => 'required|integer',
            'gender' => 'nullable|in:male,female,other', // <--- TAMBAHKAN INI (Opsional tapi bagus)

        ]);

        $data = $request->except(['_token', 'mode_form', 'character_ids']);
        $data['deskripsi'] = $request->deskripsi;
        $data['catatan'] = $request->catatan;

        $data['is_rated'] = $request->has('is_rated');
        $data['is_active'] = $request->has('is_active');

        // Handle password / email logic if needed

        if ($request->mode_form === 'Tambah') {
            $akun = AkunGame::create($data);
            if ($request->filled('character_ids')) {
                $akun->characters()->sync($request->character_ids);
            }
            $msg = 'Akun berhasil ditambahkan';
        } else {
            $akun = AkunGame::findOrFail($request->id);
            $akun->update($data);
            if ($request->filled('character_ids')) {
                $akun->characters()->sync($request->character_ids);
            } else {
                $akun->characters()->sync([]); // Kosongkan jika tidak dipilih
            }
            $msg = 'Akun berhasil diupdate';
        }

        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function edit($id)
    {
        Gate::authorize('update jual/my-account');

        $akun = AkunGame::with(['characters'])->findOrFail($id);
        return response()->json($akun);
    }

    public function updateStatusSold($id)
    {
        Gate::authorize('update jual/my-account');

        $akun = AkunGame::findOrFail($id);

        // Update status dan catat waktu terjual
        $akun->status = 'sold';
        $akun->sold_at = now(); // Mengisi kolom sold_at
        $akun->save();

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil ditandai terjual'
        ]);
    }

    public function destroy($id)
    {
        Gate::authorize('delete jual/my-account');

        $akun = AkunGame::findOrFail($id);
        $akun->characters()->sync([]); // Hapus relasi character
        $akun->forceDelete();

        return response()->json(['success' => true, 'message' => 'Akun berhasil dihapus permanen']);
    }
}
