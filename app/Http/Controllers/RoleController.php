<?php

namespace App\Http\Controllers;

use App\DataTables\RoleDataTable;
use App\Models\Role;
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
        return 'create role page';
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $error = "";
        $data['name'] = ($_POST["nama"] != "") ? $_POST["nama"] : "";
        $data['guard_name'] = ($_POST["guard"] != "") ? $_POST["guard"] : "";
        $id_role = $_POST['id_role'];
        $mode_form = ($_POST["mode_form"] != "") ? $_POST["mode_form"] : "";

        if ($mode_form == "Tambah") {
            if (Role::where('name', '=', $data['name'])->count() == 0) {
                Role::Create($data);
            } else {
                $error = "Maaf, Role Sudah Digunakan. !!!";
            }
        } else if ($mode_form == "Ubah") {
            if (Role::where('id', '=', $id_role)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                Role::find($id_role)->update($data);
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
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
        $role = Role::find($id);


        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Role::find($id)->delete();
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
