<?php

namespace App\Http\Controllers;

use App\DataTables\ServerDataTable;
use App\Models\KategoriGame;
use App\Models\ServerGame; // Gunakan model ServerGame
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(ServerDataTable $datatable)
    {
        Gate::authorize('read game/master-server');

        $title = "Master Server Game";
        // Ambil data game untuk dropdown
        $games = KategoriGame::where('is_active', 1)->get();

        return $datatable->render('master.master-game.server', compact('title', 'games'));
    }

    /**
     * Store / Update
     */
    public function store(Request $request)
    {
        Gate::authorize(
            $request->mode_form === 'Tambah'
                ? 'create game/master-server'
                : 'update game/master-server'
        );

        // Validasi sederhana (opsional, tapi disarankan)
        $request->validate([
            'code' => [
                'required',
                Rule::unique('master_server_game')
                    ->where(fn($q) => $q->where('kategori_game_id', $request->kategori_game_id))
                    ->ignore($request->id)
            ],
        ], [
            'code.unique' => 'Code server sudah digunakan pada game ini.'
        ]);

        $data = [
            'kategori_game_id' => $request->kategori_game_id,
            'name'             => $request->name,
            'code'             => $request->code,
            'is_active'        => $request->toggle ?? 0,
        ];

        if ($request->mode_form === 'Tambah') {
            ServerGame::create($data);
        } else {
            ServerGame::findOrFail($request->id)->update($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Server berhasil disimpan'
        ]);
    }

    /**
     * Edit
     */
    public function edit($id)
    {
        Gate::authorize('update game/master-server');

        // Ambil data server berdasarkan ID
        return response()->json(
            ServerGame::findOrFail($id)
        );
    }

    /**
     * Delete
     */
    public function destroy($id)
    {
        Gate::authorize('delete game/master-server');

        $server = ServerGame::findOrFail($id);

        // Gunakan forceDelete() untuk menghapus permanen dari database
        $server->forceDelete();

        return response()->json([
            'success' => true,
            'msgServer' => 'Server berhasil dihapus permanen'
        ]);
    }
}
