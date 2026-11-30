<?php

namespace App\Http\Controllers;

use App\DataTables\AkunGameDataTable;
use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\KategoriAkun;
use App\Models\ServerGame;
use App\Models\MasterCharacter;
use App\Models\MasterSimpan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AkunGameController extends Controller
{
    public function index(AkunGameDataTable $dataTable)
    {
        Gate::authorize('read jual/my-account');

        $title = "Stock Akun Game";
        $games = KategoriGame::where('is_active', 1)->get();
        $profiles = MasterSimpan::where('is_active', 1)->get();

        return $dataTable->render('master.master-stock-akun.list-akun-game', compact('title', 'games', 'profiles'));
    }

    public function getGameDetails($gameId)
    {
        Gate::authorize('read jual/my-account');

        $types = KategoriAkun::where('game_id', $gameId)->where('is_active', 1)->get(['id', 'nama_tipe']);
        $servers = ServerGame::where('kategori_game_id', $gameId)->where('is_active', 1)->get(['id', 'name']);
        $characters = MasterCharacter::where('game_id', $gameId)->where('is_active', 1)->get(['id', 'name', 'rarity']);

        return response()->json([
            'types' => $types,
            'servers' => $servers,
            'characters' => $characters
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create jual/my-account');

        $request->validate([
            'game_id' => 'required',
            'harga_jual' => 'required|integer',
            'gender' => 'nullable|in:male,female,other',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048', // Validasi gambar
            'judul' => 'nullable|string|max:255', // TAMBAHKAN VALIDASI

        ]);

        $data = $request->except(['_token', 'mode_form', 'character_ids', 'image', 'quarantined_at', 'secured_at', 'secured_by']);
        $data['deskripsi'] = $request->deskripsi;
        $data['catatan'] = $request->catatan;
        $data['judul'] = $request->judul; // TAMBAHKAN INI

        $data['is_rated'] = $request->has('is_rated');
        $data['is_active'] = $request->has('is_active');

        // Handle upload gambar
        if ($request->mode_form === 'Tambah' && $request->hasFile('image')) {
            $file = $request->file('image');
            $fileName = 'akun_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('master-akun', $fileName, 'public');
            $data['image'] = $fileName;
        }

        if ($request->mode_form === 'Tambah') {
            $akun = AkunGame::create($data);
            if ($request->filled('character_ids')) {
                $akun->characters()->sync($request->character_ids);
            }
            $msg = 'Akun berhasil ditambahkan';
        } else {
            DB::transaction(function () use ($request, $data) {
                $akun = AkunGame::whereKey($request->id)->lockForUpdate()->firstOrFail();
                if ($akun->quarantined_at && ($data['status'] ?? 'sold') !== 'sold') {
                    throw ValidationException::withMessages(['status' => 'Akun sedang dikarantina. Selesaikan pengamanan akun dari menu Refund sebelum mengubah status.']);
                }

                // Handle update gambar
                if ($request->hasFile('image')) {
                    // Hapus gambar lama jika ada
                    if ($akun->image && Storage::disk('public')->exists('master-akun/' . $akun->image)) {
                        Storage::disk('public')->delete('master-akun/' . $akun->image);
                    }
                    $file = $request->file('image');
                    $fileName = 'akun_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
                    $file->storeAs('master-akun', $fileName, 'public');
                    $data['image'] = $fileName;
                }

                // Handle hapus gambar via checkbox
                if ($request->has('delete_image') && $request->delete_image == '1') {
                    if ($akun->image && Storage::disk('public')->exists('master-akun/' . $akun->image)) {
                        Storage::disk('public')->delete('master-akun/' . $akun->image);
                    }
                    $data['image'] = null;
                }

                $akun->update($data);
                if ($request->filled('character_ids')) {
                    $akun->characters()->sync($request->character_ids);
                } else {
                    $akun->characters()->sync([]);
                }
            });
            $msg = 'Akun berhasil diupdate';
        }

        return response()->json(['success' => true, 'message' => $msg]);
    }

    public function edit($id)
    {
        Gate::authorize('update jual/my-account');
        $akun = AkunGame::with(['characters'])->findOrFail($id);
        // ACC-03: catat akses kredensial (tanpa nilai rahasia)
        activity('kredensial')->performedOn($akun)->causedBy(auth()->user())->log('admin membuka kredensial (edit)');

        // Tambahkan image_url ke response
        return response()->json([
            'id' => $akun->id,
            'unique_code' => $akun->unique_code,
            'image' => $akun->image,
            'image_url' => $akun->image_url,
            'judul' => $akun->judul, // TAMBAHKAN INI

            'game_id' => $akun->game_id,
            'kategori_akun_id' => $akun->kategori_akun_id,
            'server_id' => $akun->server_id,
            'simpan_id' => $akun->simpan_id,
            'email' => $akun->email,
            'password' => $akun->password,
            'email_password' => $akun->email_password,
            'level' => $akun->level,
            'gender' => $akun->gender,
            'harga_beli' => $akun->harga_beli,
            'harga_jual' => $akun->harga_jual,
            'status' => $akun->status,
            'is_rated' => $akun->is_rated,
            'is_active' => $akun->is_active,
            'tanggal_beli' => $akun->tanggal_beli,
            'deskripsi' => $akun->deskripsi,
            'catatan' => $akun->catatan,
            'characters' => $akun->characters,
        ]);
    }

    public function updateStatusSold($id)
    {
        Gate::authorize('update jual/my-account');

        $akun = AkunGame::findOrFail($id);
        $akun->status = 'sold';
        $akun->sold_at = now();
        $akun->save();

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil ditandai terjual'
        ]);
    }

    public function destroy($id)
    {
        Gate::authorize('delete jual/my-account');

        $akun = AkunGame::findOrFail($id);

        // SEC-06: akun yang pernah ditransaksikan tidak boleh dihapus permanen
        if ($akun->transactions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun memiliki riwayat transaksi dan tidak bisa dihapus. Nonaktifkan saja.',
            ], 422);
        }

        $akun->characters()->sync([]);

        // Hapus gambar jika ada
        if ($akun->image && Storage::disk('public')->exists('master-akun/' . $akun->image)) {
            Storage::disk('public')->delete('master-akun/' . $akun->image);
        }

        $akun->forceDelete();

        return response()->json(['success' => true, 'message' => 'Akun berhasil dihapus permanen']);
    }

    public function show($id)
    {
        Gate::authorize('read jual/my-account');

        $akun = AkunGame::with(['game', 'kategoriAkun', 'server', 'simpan', 'characters'])->findOrFail($id);
        activity('kredensial')->performedOn($akun)->causedBy(auth()->user())->log('admin membuka kredensial (detail)');

        return response()->json([
            'id' => $akun->id,
            'unique_code' => $akun->unique_code,
            'image_url' => $akun->image_url,
            'judul' => $akun->judul, // TAMBAHKAN INI
            'game' => $akun->game ? $akun->game->name : null,
            'kategori_akun' => $akun->kategoriAkun ? $akun->kategoriAkun->nama_tipe : null,
            'server' => $akun->server ? $akun->server->name : null,
            'simpan' => $akun->simpan ? $akun->simpan->nama_profile : null,
            'email' => $akun->email,
            'password' => $akun->password,
            'email_password' => $akun->email_password,
            'level' => $akun->level,
            'gender' => $akun->gender,
            'harga_beli' => $akun->harga_beli,
            'harga_jual' => $akun->harga_jual,
            'status' => $akun->status,
            'is_rated' => $akun->is_rated,
            'is_active' => $akun->is_active,
            'tanggal_beli' => $akun->tanggal_beli,
            'deskripsi' => $akun->deskripsi,
            'catatan' => $akun->catatan,
            'characters' => $akun->characters->map(function ($char) {
                return [
                    'id' => $char->id,
                    'name' => $char->name,
                    'rarity' => $char->rarity,
                ];
            }),
        ]);
    }
}
