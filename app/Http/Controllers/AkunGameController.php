<?php

namespace App\Http\Controllers;

use App\DataTables\AkunGameDataTable;
use App\Http\Requests\Stock\StoreAkunGameRequest;
use App\Http\Requests\Stock\UpdateAkunGameRequest;
use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\MasterSimpan;
use App\Models\ServerGame;
use App\Services\Stock\StockAccounts;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AkunGameController extends Controller
{
    public function index(AkunGameDataTable $dataTable)
    {
        Gate::authorize('read jual/my-account');

        if (request()->ajax() && request()->wantsJson()) {
            return $dataTable->ajax();
        }

        return view('master.master-stock-akun.list-akun-game', [
            'title' => 'Stok Akun Game',
            'games' => KategoriGame::orderBy('name')->get(['id', 'name', 'is_active']),
            'servers' => ServerGame::orderBy('name')->get(['id', 'name', 'kategori_game_id']),
            'profiles' => MasterSimpan::orderBy('name')->get(['id', 'name']),
            'statuses' => StockAccounts::STATUSES,
        ]);
    }

    public function options(KategoriGame $game)
    {
        Gate::authorize('read jual/my-account');
        abort_unless($game->is_active, 404);

        return response()->json([
            'types' => $game->kategoriAkun()->where('is_active', true)->orderBy('nama_tipe')->get(['id', 'nama_tipe']),
            'servers' => $game->servers()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'characters' => $game->characters()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'rarity']),
        ]);
    }

    public function store(StoreAkunGameRequest $request, StockAccounts $stock)
    {
        try {
            $akun = $stock->serializeEmailWrites(fn () => $stock->create($request->validated(), null));
            $stock->syncImages($akun, $this->galleryUploads($request));
        } catch (ValidationException $e) {
            $request->session()->flash('error', $e->getMessage());
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->withErrors($e->errors());
        } catch (LockTimeoutException) {
            return $this->failed($request, 'Stok sedang disimpan. Coba lagi sebentar.');
        }

        return $this->saved($request, 'Akun berhasil ditambahkan.', [
            'id' => $akun->id,
            'add_another' => $request->boolean('add_another'),
        ]);
    }

    public function update(UpdateAkunGameRequest $request, AkunGame $akun, StockAccounts $stock)
    {
        try {
            $stock->update($akun, $request->validated(), null);
            $stock->syncImages(
                $akun,
                $this->galleryUploads($request),
                $request->input('delete_images', []),
                $request->input('image_order', []),
                $request->boolean('delete_image'),
            );
        } catch (ValidationException $e) {
            $request->session()->flash('error', $e->getMessage());
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->withErrors($e->errors());
        } catch (LockTimeoutException) {
            return $this->failed($request, 'Stok sedang disimpan. Coba lagi sebentar.');
        }

        return $this->saved($request, 'Perubahan akun berhasil disimpan.');
    }

    /** Foto baru dari input `images[]` plus input lama `image` (satu file). */
    private function galleryUploads(Request $request): array
    {
        $files = $request->file('images', []);
        $files = is_array($files) ? $files : [$files];

        if ($request->hasFile('image')) {
            $files[] = $request->file('image');
        }

        return array_values(array_filter($files));
    }

    public function edit(AkunGame $akun)
    {
        Gate::authorize('update jual/my-account');

        return response()->json($akun->only([
            'id', 'unique_code', 'image_url', 'judul', 'game_id', 'kategori_akun_id', 'server_id',
            'simpan_id', 'level', 'gender', 'is_active', 'tanggal_beli',
            'deskripsi', 'catatan',
        ]) + [
            'harga_beli' => (string) $akun->harga_beli,
            'harga_jual' => (string) $akun->harga_jual,
            'status' => $akun->stockStatus(),
            'values_locked' => $akun->stockValuesLocked(),
            'has_email' => filled($akun->email),
            'email_masked' => StockAccounts::maskEmail($akun->email),
            'has_password' => filled($akun->password),
            'has_email_password' => filled($akun->email_password),
            'type' => $akun->kategoriAkun?->only(['id', 'nama_tipe']),
            'server' => $akun->server?->only(['id', 'name']),
            'characters' => $akun->characters->map->only(['id', 'name', 'rarity']),
            'images' => $akun->images()->get()->map(fn ($image) => ['id' => $image->id, 'url' => $image->url])->all(),
        ])->header('Cache-Control', 'no-store');
    }

    public function credentials(Request $request, AkunGame $akun)
    {
        Gate::authorize('update jual/my-account');

        $credentials = $akun->only(StockAccounts::CREDENTIALS);
        activity('kredensial')->performedOn($akun)->causedBy($request->user())->log('admin membuka kredensial');

        return response()->json($credentials)->header('Cache-Control', 'no-store');
    }

    public function duplicate(Request $request, AkunGame $akun, StockAccounts $stock)
    {
        Gate::authorize('create jual/my-account');
        Gate::authorize('update jual/my-account');

        $copy = DB::transaction(function () use ($akun, $stock) {
            $source = AkunGame::whereKey($akun->id)->lockForUpdate()->firstOrFail();
            $data = $source->only([
                'judul', 'game_id', 'kategori_akun_id', 'server_id', 'level', 'gender', 'deskripsi',
                'harga_beli', 'harga_jual',
            ]);
            $data['character_ids'] = $source->characters()->pluck('master_character.id')->all();

            return $stock->create($data);
        }, 3);

        return $this->saved($request, 'Draf duplikat dibuat. Lengkapi data sebelum ditampilkan.', ['id' => $copy->id], $copy->id);
    }

    public function destroy(Request $request, AkunGame $akun)
    {
        Gate::authorize('delete jual/my-account');

        $deleted = DB::transaction(function () use ($akun) {
            $locked = AkunGame::whereKey($akun->id)->lockForUpdate()->firstOrFail();
            if ($locked->stockValuesLocked() || $locked->sold_at || $locked->transactions()->exists()) {
                return false;
            }

            return $locked->delete();
        }, 3);

        return $deleted
            ? $this->saved($request, 'Akun berhasil diarsipkan.')
            : $this->failed($request, 'Akun dipesan, terjual, dikarantina, atau memiliki riwayat transaksi. Sembunyikan akun dari katalog.');
    }

    private function saved(Request $request, string $message, array $data = [], ?int $edit = null)
    {
        $request->session()->flash('success', $message);

        return $request->expectsJson()
            ? response()->json($data + ['success' => true, 'message' => $message])
            : redirect()->route('my-account.index', $edit === null ? [] : ['id' => $edit]);
    }

    private function failed(Request $request, string $message)
    {
        $request->session()->flash('error', $message);

        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back();
    }
}
