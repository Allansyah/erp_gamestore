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

        Gate::authorize($mode === 'Ubah' ? 'update konfigurasi/user' : 'create konfigurasi/user');

        // Hanya Superuser yang boleh memberi role Superuser (SEC-02)
        if ($request->userRole && Role::find($request->userRole)?->name === 'Superuser' && ! $request->user()->hasRole('Superuser')) {
            abort(403);
        }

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
                activity('akses')->performedOn($user)->causedBy($request->user())
                    ->withProperties(['role' => $roleName])->log('role diberikan');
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

            // Akun Superuser hanya boleh diubah oleh Superuser
            if ($user->hasRole('Superuser') && ! $request->user()->hasRole('Superuser')) {
                abort(403);
            }

            $user->update($data);

            // Update role (hapus lama → isi baru)
            if ($request->userRole) {
                $roleName = Role::find($request->userRole)->name;
                $oldRoles = $user->getRoleNames()->all();
                $user->syncRoles([$roleName]);
                if ($oldRoles !== [$roleName]) {
                    activity('akses')->performedOn($user)->causedBy($request->user())
                        ->withProperties(['from' => $oldRoles, 'to' => $roleName])->log('role diubah');
                }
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
        Gate::authorize('update konfigurasi/user');

        $user = User::with('roles')->find($id);

        return response()->json($user);
    }

    /**
     * Delete User
     */
    public function destroy(string $id)
    {
        Gate::authorize('delete konfigurasi/user');

        $user = User::find($id);

        if ($user && $user->hasRole('Superuser') && ! auth()->user()->hasRole('Superuser')) {
            abort(403);
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'msgServer' => 'User tidak ditemukan'
            ]);
        }

        if ($user->hasFinancialRecords()) {
            return response()->json([
                'success' => false,
                'msgServer' => 'User memiliki riwayat transaksi dan tidak bisa dihapus. Nonaktifkan statusnya.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'msgServer' => 'User berhasil dihapus'
        ]);
    }
}
