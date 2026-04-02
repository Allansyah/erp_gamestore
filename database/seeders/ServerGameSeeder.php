<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriGame;
use App\Models\ServerGame;

class ServerGameSeeder extends Seeder
{
    public function run(): void
    {
        $servers = [
            ['name' => 'Indonesia', 'code' => 'ID'],
            ['name' => 'Malaysia', 'code' => 'MY'],
            ['name' => 'Singapore', 'code' => 'SG'],
            ['name' => 'Global', 'code' => 'GLOBAL'],
        ];

        $games = KategoriGame::all();

        foreach ($games as $game) {
            foreach ($servers as $server) {

                ServerGame::create([
                    'kategori_game_id' => $game->id,
                    'name' => $server['name'],
                    'code' => $server['code'],
                ]);
            }
        }
    }
}
