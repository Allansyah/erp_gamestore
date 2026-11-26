<?php

namespace App\Http\Controllers;

use App\Models\KategoriGame;
use App\Models\ListJoki;

// SEO dasar (PRD §11): hanya halaman publik; halaman privat diblok di robots.txt
class SitemapController extends Controller
{
    public function index()
    {
        $urls = collect(['/', '/accounts', '/joki', '/ulasan', '/bantuan', '/syarat-ketentuan', '/kebijakan-privasi', '/kebijakan-refund'])
            ->map(fn ($path) => url($path))
            ->merge(KategoriGame::where('is_active', 1)->whereNotNull('code')->pluck('code')->map(fn ($code) => url('/games/' . $code)))
            ->merge(ListJoki::where('is_active', true)->pluck('id')->map(fn ($id) => url('/joki/service/' . $id)));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . $urls->map(fn ($url) => '  <url><loc>' . e($url) . '</loc></url>')->implode("\n")
            . "\n</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
