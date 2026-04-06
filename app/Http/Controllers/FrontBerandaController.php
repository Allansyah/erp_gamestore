<?php

namespace App\Http\Controllers;

use App\Models\KategoriGame;
use App\Models\AkunGame;

class FrontBerandaController extends Controller
{
    public function index()
    {
        $games = KategoriGame::where('is_active', 1)->get();

        $featuredAccounts = AkunGame::where('status', 'ready')
            ->with(['game', 'kategoriAkun', 'server', 'characters'])
            ->latest()
            ->take(5)
            ->get();

        return view('pages.front-beranda', compact('games', 'featuredAccounts'));
    }
}
