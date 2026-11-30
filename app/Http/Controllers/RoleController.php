<?php

namespace App\Http\Controllers;

use App\DataTables\RoleDataTable;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;

class RoleController extends Controller
{

    public function index(RoleDataTable $datatable)
    {
        //
        Gate::authorize('read konfigurasi/role');

        // if (!Gate::allows('read role')) {
        //     abort(403, 'unauthorized');
        // }

        $title = "List Role";

        return $datatable->render('konfigurasi.role', compact('title'));

        // return view('konfigurasi.role',compact('title'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('create konfigurasi/role');

        return 'create role page';
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize(($request->mode_form === 'Ubah' ? 'update ' : 'create ') . 'konfigurasi/role');

        $error = "";
        $data['name'] = ($_POST["nama"] != "") ? $_POST["nama"] : "";
        $data['guard_name'] = ($_POST["guard"] != "") ? $_POST["guard"] : "";
        $id_role = $_POST['id_role'];
        $mode_form = ($_POST["mode_form"] != "") ? $_POST["mode_form"] : "";

        abort_if(in_array($data['name'], User::BUILT_IN_ROLES, true), 403);

        if ($mode_form == "Tambah") {
            if (Role::where('name', '=', $data['name'])->count() == 0) {
                Role::Create($data);
            } else {
                $error = "Maaf, Role Sudah Digunakan. !!!";
            }
        } else if ($mode_form == "Ubah") {
            if (Role::where('id', '=', $id_role)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                $role = Role::findOrFail($id_role);
                abort_if(in_array($role->name, User::BUILT_IN_ROLES, true), 403);
                $role->update($data);
            } else {
                $error = "Maaf, Role Tidak ditemukan. !!!";
            }
        }
        if (response() === FALSE) {
            $return["msgServer"] = "Simpan Data Role Gagal. !!!";
            $return["success"] = FALSE;
        } else {
            if ($error != "") {
                $return["msgServer"] = $error;
                $return["success"] = FALSE;
            } else {
                $return["msgServer"] = "Simpan Data Role Berhasil.";
                $return["success"] = TRUE;
            }
        }
        echo json_encode($return);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        Gate::authorize('read konfigurasi/role');

    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Gate::authorize('update konfigurasi/role');

        //
        $role = Role::find($id);


        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Gate::authorize('update konfigurasi/role');

        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Gate::authorize('delete konfigurasi/role');

        $role = Role::findOrFail($id);
        abort_if(in_array($role->name, User::BUILT_IN_ROLES, true), 403);
        $role->delete();
        if (response() === false) {
            $return["msgServer"] = "Hapus Data Role Gagal.";
            $return["success"] = false;
        } else {
            $return["msgServer"] = "Hapus Data Role Berhasil.";
            $return["success"] = true;
        }
        echo json_encode($return);
    }
}
