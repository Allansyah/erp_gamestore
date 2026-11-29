<?php

namespace App\Http\Controllers;

use App\DataTables\UserDataTable;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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

        // AI-05: validasi semua isian. Password mengikuti aturan kekuatan sesuai role tujuan
        // (Superuser/Administrator: min 12 + huruf besar/kecil/angka/simbol; lainnya: min 8 + huruf & angka).
        $targetRole = $request->userRole ? Role::find($request->userRole) : null;
        $passwordRule = $targetRole && in_array($targetRole->name, PasswordRules::ADMIN_ROLES, true)
            ? PasswordRules::admin() : PasswordRules::standard();
        $isUpdate = $mode === 'Ubah';

        $validator = Validator::make($request->all(), [
            'mode_form' => ['required', Rule::in(['Tambah', 'Ubah'])],
            'id_user' => [Rule::requiredIf($isUpdate), 'nullable', 'integer', 'exists:users,id'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\r\n]/',
                Rule::unique('users', 'email')->ignore($isUpdate ? (int) $userId : null)],
            'username' => ['nullable', 'string', 'alpha_dash', 'min:3', 'max:100',
                Rule::unique('users', 'username')->ignore($isUpdate ? (int) $userId : null)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'userRole' => [Rule::requiredIf(! $isUpdate), 'nullable', 'integer', 'exists:roles,id'],
            'password' => [Rule::requiredIf(! $isUpdate), 'nullable', 'string', $passwordRule],
            'toggle' => ['nullable', Rule::in(['active', 'inactive'])],
        ], [], [
            'nama' => 'nama', 'userRole' => 'role', 'phone' => 'nomor HP', 'id_user' => 'user',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'msgServer' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ]); // 200 + success:false: form admin (jQuery) menampilkan msgServer lewat toastr
        }

        $data = [
            'name'      => $request->nama,
            'email'     => strtolower(trim((string) $request->email)),
            'phone'     => $request->phone,
            'username'  => $request->username ?: null,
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
