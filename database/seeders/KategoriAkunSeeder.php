<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriGame;
use App\Models\KategoriAkun;

class KategoriAkunSeeder extends Seeder
{
    public function run(): void
    {
        $games = KategoriGame::all();

        foreach ($games as $game) {
            $types = [
                'Akun Baru' => 'AB',
                'Akun Sultan' => 'AS',
                'Akun End Game' => 'EG', // Diubah dari AEG jadi EG (2 huruf)
                'Akun Starter' => 'ST'  // Diubah dari AST jadi ST (2 huruf)
            ];

            foreach ($types as $type => $kode) {
                KategoriAkun::create([
                    'game_id' => $game->id,
                    'nama_tipe' => $type,
                    'kode_kategori' => $kode, // Hanya 2 huruf, tanpa tambahan kode game
                    'deskripsi' => $type . ' untuk game ' . $game->name,
                    'is_active' => 1
                ]);
            }
        }
    }
}
