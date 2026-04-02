<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriGame;

class KategoriGameSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            [
                'name' => 'Mobile Legends',
                'code' => 'ML',
                'description' => 'Game MOBA populer dari Moonton'
            ],
            [
                'name' => 'Free Fire',
                'code' => 'FF',
                'description' => 'Game Battle Royale dari Garena'
            ],
            [
                'name' => 'Wuthering Waves',
                'code' => 'WUWA',
                'description' => 'Game RPG Open World'
            ],
            [
                'name' => 'Genshin Impact',
                'code' => 'GENSHIN',
                'description' => 'Game RPG dari Hoyoverse'
            ],
        ];

        foreach ($games as $game) {
            KategoriGame::create($game);
        }
    }
}
