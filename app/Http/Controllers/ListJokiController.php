<?php

namespace App\Http\Controllers;

use App\DataTables\ListJokiDataTable;
use App\Models\ListJoki;
use App\Models\KategoriGame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ListJokiController extends Controller
{
    public function index(ListJokiDataTable $dataTable)
    {
        Gate::authorize('read joki/master-joki');
        $title = "Master List Joki";
        $games = KategoriGame::where('is_active', 1)->get();

        return $dataTable->render('master.list-akun-joki', compact('title', 'games'));
    }



    // API untuk ambil kategori joki berdasarkan Game ID

    public function store(Request $request)
    {
        Gate::authorize('create joki/master-joki');

        $request->validate([
            'game_id' => 'required',
            'judul' => 'required|string|max:255',
            'harga' => 'required|integer',
        ]);

        $data = $request->except(['_token', 'mode_form']);
        $data['is_active'] = $request->has('is_active');

        if ($request->mode_form === 'Tambah') {
            ListJoki::create($data);
            $msg = 'List Joki berhasil ditambahkan';
        } else {
            $joki = ListJoki::findOrFail($request->id);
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
        $joki->forceDelete();

        return response()->json(['success' => true, 'message' => 'Data berhasil dihapus permanen']);
    }
}
