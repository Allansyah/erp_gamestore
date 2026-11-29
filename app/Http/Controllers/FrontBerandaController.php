<?php

namespace App\Http\Controllers;

use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\ListJoki;
use App\Models\Review;

class FrontBerandaController extends Controller
{
    public function index()
    {
        // Jumlah stok akun siap jual & layanan joki aktif per game (data asli, bukan angka hiasan)
        $games = \Illuminate\Support\Facades\Cache::remember('storefront.home.games', 60, fn () => KategoriGame::where('is_active', 1)
            ->withCount([
                'akunGame as ready_accounts_count' => fn ($q) => $q->where('status', 'ready'),
                'jokiServices as joki_services_count' => fn ($q) => $q->where('is_active', 1)->where('status', 'ready'),
            ])
            ->orderBy('name')
            ->get());

        $featuredAccounts = AkunGame::forCatalog()
            ->latest()
            ->take(8)
            ->get();

        $jokiServices = ListJoki::where('is_active', 1)->where('status', 'ready')
            ->with('game')
            ->latest()
            ->take(4)
            ->get();

        $reviews = Review::summary([], null, 3);

        return view('pages.front-beranda', compact('games', 'featuredAccounts', 'jokiServices', 'reviews'));
    }
}
