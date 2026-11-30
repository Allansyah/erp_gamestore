<?php

namespace App\Http\Controllers;

use App\DataTables\AksesRoleDataTable;
use App\Models\AksesRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AksesRoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function __construct()
    {
        $this->akses = new AksesRole();
    }

    public function index(AksesRoleDataTable $datatable)
    {
        Gate::authorize('read konfigurasi/akses-role');

        // if (!Gate::allows('read role')) {
        //     abort(403, 'unauthorized');
        // }

//        {{dd($this->akses->getRoleId());}}
        $role = $this->akses->getRoleId();
        $title = "List Role Akses";

        return $datatable->render('konfigurasi.aksesrole', compact('title', 'role'));

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('update konfigurasi/akses-role');


    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        Gate::authorize('update konfigurasi/akses-role');

        $error = "";
        $data['role_id'] = (string) $request->input('id_role', '');
        $data['permission_id'] = (string) $request->input('permit', '');
        abort_if(DB::table('permissions')->where('id', $data['permission_id'])
            ->where('name', 'manage developer-tools')->exists(), 403);
        if ($this->akses->CheckData($data['role_id'], $data['permission_id']) == 0) {

            DB::table('role_has_permissions')->insert($data);
            // Insert langsung ke tabel → cache permission Spatie wajib dibersihkan agar langsung berlaku
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            activity('akses')->causedBy(auth()->user())
                ->withProperties(['role_id' => $data['role_id'], 'permission_id' => $data['permission_id']])
                ->log('permission diberikan ke role');
        } else {
            $error = "Maaf, Role Akses Sudah Diberikan. !!!";
        }

        if (response() === FALSE) {
            $return["msgServer"] = "Simpan Data Menu Gagal. !!!";
            $return["success"] = FALSE;
        } else {
            if ($error != "") {
                $return["msgServer"] = $error;
                $return["success"] = FALSE;
            } else {
                $return["msgServer"] = "Simpan Data Menu Berhasil.";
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
        Gate::authorize('read konfigurasi/akses-role');

        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        Gate::authorize('update konfigurasi/akses-role');

        $data['roleid'] = $id;
        $data['role'] =  DB::table('role_has_permissions')->where('role_id','=',$id)->get();

        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        Gate::authorize('update konfigurasi/akses-role');

        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        Gate::authorize('update konfigurasi/akses-role');

        $role_id = $request->input('role');
//        dd($id, $request->input('role'));

        DB::table('role_has_permissions')
            ->where('role_id', '=', $role_id)
            ->where('permission_id', '=', $id)
            ->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        activity('akses')->causedBy(auth()->user())
            ->withProperties(['role_id' => $role_id, 'permission_id' => $id])
            ->log('permission dicabut dari role');
        if (response() === false) {
            $return["msgServer"] = "Hapus Role Akses Gagal.";
            $return["success"] = false;
        } else {
            $return["msgServer"] = "Hapus Role Akses Berhasil.";
            $return["success"] = true;
        }
        echo json_encode($return);
    }

}
