<?php

namespace App\Http\Controllers;

use App\DataTables\MasterSimpanDataTable;
use App\Models\MasterSimpan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MasterSimpanController extends Controller
{
    public function index(MasterSimpanDataTable $datatable)
    {
        Gate::authorize('read game/master-profile-chrome');

        $title = "Master Simpan Profil";
        return $datatable->render('master.master-game.simpan', compact('title'));
    }

    public function store(Request $request)
    {
        Gate::authorize(
            $request->mode_form === 'Tambah'
                ? 'create game/master-profile-chrome'
                : 'update game/master-profile-chrome'
        );

        $request->validate([
            'name' => 'required',
            'code' => 'required|unique:master_simpan,code,' . $request->id,
        ]);

        $data = [
            'name'        => $request->name,
            'code'        => $request->code,
            'description' => $request->description,
            'is_active'   => $request->toggle ?? 0,
        ];

        if ($request->mode_form === 'Tambah') {
            MasterSimpan::create($data);
        } else {
            MasterSimpan::findOrFail($request->id)->update($data);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profil Simpan berhasil disimpan'
        ]);
    }

    public function edit($id)
    {
        Gate::authorize('update game/master-profile-chrome');

        return response()->json(
            MasterSimpan::findOrFail($id)
        );
    }

    public function destroy($id)
    {
        Gate::authorize('delete game/master-profile-chrome');

        $data = MasterSimpan::findOrFail($id);
        $data->forceDelete(); // Hapus permanen

        return response()->json([
            'success' => true,
            'msgServer' => 'Profil Simpan berhasil dihapus'
        ]);
    }
}
