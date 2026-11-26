<?php
// app/Http/Controllers/JokiController.php

namespace App\Http\Controllers;

use App\Models\KategoriGame;
use App\Models\ListJoki;
use Illuminate\Http\Request;

class JokiController extends Controller
{
    public function index()
    {
        // Perbaiki ini - ambil games dan tampilkan ke halaman index yang benar
        $games = KategoriGame::where('is_active', 1)->get();

        // Ganti view ke halaman index joki (bukan detail)
        return view('pages.front-joki.joki', compact('games'));
    }

    public function gameServices($code)
    {
        $game = KategoriGame::where('code', $code)
            ->where('is_active', 1)
            ->firstOrFail();

        $services = ListJoki::with('game')
            ->where('game_id', $game->id)
            ->where('is_active', true)
            ->where('status', 'ready')
            ->orderBy('harga', 'asc')
            ->paginate(12);

        $featuredServices = ListJoki::with('game')
            ->where('game_id', $game->id)
            ->where('is_active', true)
            ->where('status', 'ready')
            ->orderBy('harga', 'desc')
            ->limit(3)
            ->get();

        return view('pages.front-joki.joki-services', compact('game', 'services', 'featuredServices'));
    }

    public function serviceDetail($id)
    {
        $service = ListJoki::with('game')
            ->where('is_active', true)
            ->findOrFail($id);

        $similarServices = ListJoki::with('game')
            ->where('game_id', $service->game_id)
            ->where('id', '!=', $service->id)
            ->where('is_active', true)
            ->where('status', 'ready')
            ->limit(4)
            ->get();

        // REV-02: agregat ulasan per layanan (published saja) + filter bintang
        $reviewSummary = \App\Models\Review::summary(['list_joki_id' => $service->id], request()->integer('bintang') ?: null);

        return view('pages.front-joki.joki-detail', compact('service', 'similarServices', 'reviewSummary'));
    }

    public function filterServices(Request $request)
    {
        $query = ListJoki::with('game')
            ->where('is_active', true)
            ->where('status', 'ready');

        if ($request->game_id) {
            $query->where('game_id', $request->game_id);
        }

        if ($request->sort === 'price_asc') {
            $query->orderBy('harga', 'asc');
        } elseif ($request->sort === 'price_desc') {
            $query->orderBy('harga', 'desc');
        } else {
            $query->latest();
        }

        $services = $query->paginate(12);

        if ($request->ajax()) {
            return view('components.front-joki-card-list', compact('services'))->render();
        }

        return response()->json($services);
    }
}
