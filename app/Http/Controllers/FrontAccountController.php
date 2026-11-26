<?php

namespace App\Http\Controllers;

use App\Models\KategoriGame;
use App\Models\AkunGame;
use App\Models\Transaction;
use Illuminate\Http\Request;

class FrontAccountController extends Controller
{
    /**
     * Halaman utama marketplace akun
     * GET /accounts
     */
    public function index()
    {
        // Fallback: expire transaksi kedaluwarsa + lepas kunci akun saat halaman diakses
        Transaction::expireStalePending();

        $games = KategoriGame::where('is_active', 1)->get();

        $accounts = AkunGame::where('status', 'ready')
            ->with(['game', 'kategoriAkun', 'server', 'characters'])
            ->latest()
            ->paginate(12);

        // ✅ Ganti dari 'pages.front-accounts.index' ke 'pages.front-accounts.accounts'
        return view('pages.front-accounts.accounts', compact('games', 'accounts'));
    }

    /**
     * Halaman detail game + daftar akun berdasarkan game
     * GET /games/{code}
     */
    public function gameDetail($code)
    {
        $game = KategoriGame::where('code', $code)
            ->where('is_active', 1)
            ->firstOrFail();

        $accounts = AkunGame::where('game_id', $game->id)
            ->where('status', 'ready')
            ->with(['game', 'kategoriAkun', 'server', 'characters'])
            ->latest()
            ->paginate(12);

        // ✅ Ganti dari 'pages.front-accounts.game-detail' ke 'pages.front-accounts.game-detail-accounts'
        // REV-02: agregat ulasan pembelian akun per game (published saja) + filter bintang
        $reviewSummary = \App\Models\Review::summary(['game_id' => $game->id, 'reviewable_type' => \App\Models\Transaction::class], request()->integer('bintang') ?: null);

        return view('pages.front-accounts.game-detail-accounts', compact('game', 'accounts', 'reviewSummary'));
    }

    /**
     * Filter & Sorting untuk halaman game detail
     * GET /games/{code}/filter
     */
    public function filterGame(Request $request, $code)
    {
        $game = KategoriGame::where('code', $code)->firstOrFail();

        $query = AkunGame::where('game_id', $game->id)
            ->where('status', 'ready');

        // Filter by tipe akun
        if ($request->tipe_akun) {
            $query->where('kategori_akun_id', $request->tipe_akun);
        }

        // Sorting
        $sort = $request->sort ?? 'terbaru';
        switch ($sort) {
            case 'termurah':
                $query->orderBy('harga_jual', 'asc');
                break;
            case 'termahal':
                $query->orderBy('harga_jual', 'desc');
                break;
            default:
                $query->latest();
        }

        $accounts = $query->paginate(12);

        if ($request->ajax()) {
            return view('components.account-list', compact('accounts'))->render();
        }

        // ✅ Ganti juga di sini
        // REV-02: agregat ulasan pembelian akun per game (published saja) + filter bintang
        $reviewSummary = \App\Models\Review::summary(['game_id' => $game->id, 'reviewable_type' => \App\Models\Transaction::class], request()->integer('bintang') ?: null);

        return view('pages.front-accounts.game-detail-accounts', compact('game', 'accounts', 'reviewSummary'));
    }

    /**
     * Halaman detail akun
     * GET /account/{id}
     */
    public function accountDetail($id)
    {
        // Fallback: expire transaksi kedaluwarsa + lepas kunci akun saat halaman diakses
        Transaction::expireStalePending();

        $account = AkunGame::where('id', $id)
            ->whereIn('status', ['ready', 'pending'])
            ->with(['game', 'kategoriAkun', 'server', 'simpan', 'characters'])
            ->firstOrFail();

        $relatedAccounts = AkunGame::where('game_id', $account->game_id)
            ->where('status', 'ready')
            ->where('id', '!=', $account->id)
            ->with(['game', 'kategoriAkun', 'server', 'characters'])
            ->latest()
            ->take(4)
            ->get();

        // ✅ Ini sudah benar (account-detail.blade.php ada)
        return view('pages.front-accounts.account-detail', compact('account', 'relatedAccounts'));
    }
}
