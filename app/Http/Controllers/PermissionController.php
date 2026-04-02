<?php

namespace App\Http\Controllers;
use App\DataTables\PermissionsDataTable;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(PermissionsDataTable $datatable)
    {
        Gate::authorize('read konfigurasi/permissions');

        // if (!Gate::allows('read role')) {
        //     abort(403, 'unauthorized');
        // }

        $title = "List Permissions";

        return $datatable->render('konfigurasi.permissions', compact('title'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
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
            if (Permission::where('name', '=', $data['name'])->count() == 0) {
                Permission::Create($data);
            } else {
                $error = "Maaf, Permissions Sudah Digunakan. !!!";
            }
        } else if ($mode_form == "Ubah") {
            if (Permission::where('id', '=', $id_role)->count() > 0) {
                $data['updated_at'] = date("Y-m-d H:i:s");
                Permission::where('id', $id_role)->update($data);
            } else {
                $error = "Maaf, Permissions Tidak ditemukan. !!!";
            }
        }
        if (response() === FALSE) {
            $return["msgServer"] = "Simpan Data Permissions Gagal. !!!";
            $return["success"] = FALSE;
        } else {
            if ($error != "") {
                $return["msgServer"] = $error;
                $return["success"] = FALSE;
            } else {
                $return["msgServer"] = "Simpan Data Permissions Berhasil.";
                $return["success"] = TRUE;
            }
        }
        echo json_encode($return);
    }

    /**
     * Display the specified resource.
     */
    public function show(Permission $permission)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
        $role = Permission::find($id);
        return response()->json($role);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Permission $permission)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Permission::find($id)->delete();
        if (response() === false) {
            $return["msgServer"] = "Hapus Data Permissions Gagal.";
            $return["success"] = false;
        } else {
            $return["msgServer"] = "Hapus Data Permissions Berhasil.";
            $return["success"] = true;
        }
        echo json_encode($return);
    }
}
