<?php

namespace App\Http\Controllers;


use App\DataTables\MasterCharacterDataTable;
use App\Models\MasterCharacter;
use App\Models\KategoriGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MasterCharacterController extends Controller
{
    public function index(MasterCharacterDataTable $datatable)
    {
        Gate::authorize('read game/master-character');

        $title = "Master Character";
        $games = KategoriGame::where('is_active', 1)->get();

        return $datatable->render('master.master-game.character', compact('title', 'games'));
    }

    public function store(Request $request)
    {
        Gate::authorize(
            $request->mode_form === 'Tambah'
                ? 'create game/master-character'
                : 'update game/master-character'
        );

        $request->validate([
            'game_id' => 'required',
            'name' => 'required',
            'rarity' => 'required|integer|min:1|max:5',
            'element' => 'required',
        ]);

        $data = [
            'game_id'    => $request->game_id,
            'name'       => $request->name,
            'rarity'     => $request->rarity,
            'element'    => $request->element,
            'is_active'  => $request->toggle ?? 0,
        ];

        if ($request->mode_form === 'Tambah') {
            MasterCharacter::create($data);
        } else {
            MasterCharacter::findOrFail($request->id)->update($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Character berhasil disimpan'
        ]);
    }

    public function edit($id)
    {
        Gate::authorize('update game/master-character');

        return response()->json(
            MasterCharacter::findOrFail($id)
        );
    }

    public function destroy($id)
    {
        Gate::authorize('delete game/master-character');

        $data = MasterCharacter::findOrFail($id);
        $data->forceDelete(); // Hapus permanen

        return response()->json([
            'success' => true,
            'msgServer' => 'Character berhasil dihapus'
        ]);
    }
}
