<?php

namespace App\Http\Controllers;

use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\ListJoki;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pencarian toko: game, akun yang masih tersedia, dan layanan joki aktif.
 * Hanya data publik (akun status ready, layanan aktif). Kredensial akun tidak pernah ikut dicari/ditampilkan.
 */
class SearchController extends Controller
{
    public const MIN_LENGTH = 2;

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $q = mb_substr(preg_replace('/\s+/', ' ', $q), 0, 50);

        $games = $accounts = $services = collect();

        if (mb_strlen($q) >= self::MIN_LENGTH) {
            // Escape wildcard LIKE agar input "%" atau "_" dicari sebagai teks biasa
            $like = '%' . addcslashes($q, '%_\\') . '%';

            $games = KategoriGame::where('is_active', 1)
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like))
                ->orderBy('name')->limit(12)->get();

            $gameIds = KategoriGame::where('is_active', 1)->where('name', 'like', $like)->pluck('id');

            $accounts = AkunGame::where('status', 'ready')->visibleInCatalog()
                ->where(fn ($w) => $w->where('judul', 'like', $like)
                    ->orWhere('unique_code', 'like', $like)
                    ->orWhereIn('game_id', $gameIds))
                ->with(['game', 'kategoriAkun', 'server', 'characters'])
                ->latest()->limit(12)->get();

            $services = ListJoki::where('is_active', 1)->where('status', 'ready')
                ->where(fn ($w) => $w->where('judul', 'like', $like)->orWhereIn('game_id', $gameIds))
                ->with('game')->latest()->limit(8)->get();
        }

        return view('pages.search', [
            'q' => $q,
            'tooShort' => $q !== '' && mb_strlen($q) < self::MIN_LENGTH,
            'games' => $games,
            'accounts' => $accounts,
            'services' => $services,
            'total' => $games->count() + $accounts->count() + $services->count(),
            'popularGames' => KategoriGame::where('is_active', 1)->orderBy('name')->limit(8)->get(),
        ]);
    }
}
