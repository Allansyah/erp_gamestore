<?php

namespace App\Http\Controllers;

use App\DataTables\UserDataTable;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(UserDataTable $datatable)
    {
        Gate::authorize('read konfigurasi/user');

        $title = "List User";
        $role = Role::orderBy('id')->get();

        return $datatable->render('konfigurasi.user', compact('title', 'role'));
    }

    /**
     * Store a newly created resource.
     */
    public function store(Request $request)
    {
        $mode = $request->mode_form;
        $userId = $request->id_user;

        $data = [
            'name'      => $request->nama,
            'email'     => $request->email,
            'phone'     => $request->phone,
            'username'  => $request->username ?? null,
            'status' => $request->toggle === 'active' ? 'active' : 'inactive',
        ];

        if (!empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        }

        /**
         * TAMBAH USER
         */
        if ($mode === "Tambah") {

            // Cek email unik
            if (User::where('email', $data['email'])->exists()) {
                return response()->json([
                    'success' => false,
                    'msgServer' => 'Email telah terdaftar',
                ]);
            }

            $user = User::create($data);

            // Assign role
            if ($request->userRole) {
                $roleName = Role::find($request->userRole)->name;
                $user->assignRole($roleName);
            }

            return response()->json([
                'success' => true,
                'msgServer' => 'User berhasil ditambahkan',
            ]);
        }

        /**
         * UPDATE USER
         */
        if ($mode === "Ubah") {

            $user = User::find($userId);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'msgServer' => 'User tidak ditemukan',
                ]);
            }

            $user->update($data);

            // Update role (hapus lama → isi baru)
            if ($request->userRole) {
                $roleName = Role::find($request->userRole)->name;
                $user->syncRoles([$roleName]);
            }

            return response()->json([
                'success' => true,
                'msgServer' => 'User berhasil diperbarui',
            ]);
        }

        return response()->json([
            'success' => false,
            'msgServer' => 'Mode form tidak valid',
        ]);
    }

    /**
     * Edit User (AJAX)
     */
    public function edit(string $id)
    {
        $user = User::with('roles')->find($id);

        return response()->json($user);
    }

    /**
     * Delete User
     */
    public function destroy(string $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'msgServer' => 'User tidak ditemukan'
            ]);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'msgServer' => 'User berhasil dihapus'
        ]);
    }
}
