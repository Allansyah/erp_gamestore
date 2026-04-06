<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\KategoriAkun;
use App\Models\ServerGame;
use App\Models\MasterSimpan;
use App\Models\MasterCharacter;

class AkunGameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ambil data master yang sudah ada
        $games = KategoriGame::where('is_active', 1)->get();
        $profiles = MasterSimpan::where('is_active', 1)->get();

        // Validasi data master
        if ($games->isEmpty()) {
            $this->command->error('❌ Tidak ada data KategoriGame. Jalankan KategoriGameSeeder dulu!');
            return;
        }

        if ($profiles->isEmpty()) {
            $this->command->warn('⚠️ Tidak ada data MasterSimpan. Profile akan dikosongkan.');
        }

        $statuses = ['ready', 'pending', 'sold'];
        $genders = ['male', 'female', 'other'];

        $totalCreated = 0;
        $totalCharactersAttached = 0;

        $this->command->info('');
        $this->command->info('📦 Mulai membuat data dummy AkunGame...');
        $this->command->info('=====================================');

        foreach ($games as $game) {
            // Ambil tipe akun berdasarkan game
            $tipeAkuns = KategoriAkun::where('game_id', $game->id)
                ->where('is_active', 1)
                ->get();

            if ($tipeAkuns->isEmpty()) {
                $this->command->warn("  ⚠️ Game {$game->name} tidak memiliki tipe akun. Lewati...");
                continue;
            }

            // Ambil server berdasarkan game
            $servers = ServerGame::where('kategori_game_id', $game->id)
                ->where('is_active', 1)
                ->get();

            if ($servers->isEmpty()) {
                $this->command->warn("  ⚠️ Game {$game->name} tidak memiliki server. Lewati...");
                continue;
            }

            // Ambil characters berdasarkan game
            $characters = MasterCharacter::where('game_id', $game->id)
                ->where('is_active', 1)
                ->get();

            // Buat 3-8 akun per game
            $akunPerGame = rand(3, 8);
            $gameCreated = 0;

            $this->command->info("  🎮 Game: {$game->name} ({$akunPerGame} akun)");

            for ($i = 1; $i <= $akunPerGame; $i++) {
                $tipeAkun = $tipeAkuns->random();
                $server = $servers->random();
                $profile = $profiles->isNotEmpty() ? $profiles->random() : null;

                // Random karakter (0-3 karakter per akun)
                $selectedCharacters = [];
                if ($characters->isNotEmpty()) {
                    $charCount = rand(0, min(3, $characters->count()));
                    if ($charCount > 0) {
                        $selectedCharacters = $characters->random($charCount)->pluck('id')->toArray();
                    }
                }

                // Generate random tanggal beli (1-365 hari yang lalu)
                $tanggalBeli = now()->subDays(rand(1, 365))->format('Y-m-d');

                // Harga random
                $hargaBeli = rand(50000, 500000);

                $hargaJual = $hargaBeli + rand(50000, 300000);



                // Status random dengan bobot (70% ready, 15% pending, 15% sold)
                $statusRand = rand(1, 100);
                if ($statusRand <= 70) {
                    $status = 'ready';
                    $soldAt = null;
                } elseif ($statusRand <= 85) {
                    $status = 'pending';
                    $soldAt = null;
                } else {
                    $status = 'sold';
                    $soldAt = now()->subDays(rand(1, 30));
                }

                // PERBAIKAN: Email dummy (gunakan kode kategori yang sudah 2 huruf)
                $emailDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'protonmail.com', 'icloud.com'];
                // Hanya gunakan game code dan kode kategori (tanpa tambahan)
                $emailUsername = strtolower($game->code) . '.' . strtolower($tipeAkun->kode_kategori) . rand(100, 999);
                $email = $emailUsername . '@' . $emailDomains[array_rand($emailDomains)];

                // Level random
                $level = rand(1, 100) . (rand(0, 1) ? '+' : '');
                $judulOptions = [
                    "Akun {$tipeAkun->nama_tipe} Premium",
                    "{$game->name} {$tipeAkun->nama_tipe} Siap Pakai",
                    "Akun {$tipeAkun->nama_tipe} {$server->name}",
                    "{$game->name} Level {$level} {$tipeAkun->nama_tipe}",
                    "Akun Langka {$tipeAkun->nama_tipe} - {$server->name}"
                ];
                $judul = $judulOptions[array_rand($judulOptions)];


                // Deskripsi dinamis
                $deskripsiOptions = [
                    "Akun {$tipeAkun->nama_tipe} siap pakai",
                    "Akun {$tipeAkun->nama_tipe} dengan karakter lengkap",
                    "Akun {$tipeAkun->nama_tipe} murah meriah",
                    "Akun {$tipeAkun->nama_tipe} siap jual",
                    "Akun {$tipeAkun->nama_tipe} terpercaya"
                ];

                $deskripsi = $deskripsiOptions[array_rand($deskripsiOptions)] . " - Level {$level}";

                // Buat akun (unique_code akan auto-generate dari model)
                $akun = AkunGame::create([
                    'game_id' => $game->id,
                    'kategori_akun_id' => $tipeAkun->id,
                    'server_id' => $server->id,
                    'simpan_id' => $profile ? $profile->id : null,
                    'judul' => $judul, // TAMBAHKAN INI
                    'email' => $email,
                    'password' => 'pass' . rand(1000, 9999),
                    'email_password' => 'emlpass' . rand(1000, 9999),
                    'level' => $level,
                    'gender' => $genders[array_rand($genders)],
                    'harga_beli' => $hargaBeli,
                    'harga_jual' => $hargaJual,
                    'status' => $status,
                    'sold_at' => $soldAt,
                    'is_rated' => rand(0, 1),
                    'tanggal_beli' => $tanggalBeli,
                    'deskripsi' => $deskripsi,
                    'catatan' => rand(0, 1) ? "Catatan: " . $this->getRandomCatatan() : null,
                    'is_active' => rand(0, 1),
                ]);

                // Tampilkan unique code yang dihasilkan untuk verifikasi
                $this->command->line("      🔑 Akun #{$akun->id}: {$akun->unique_code}");

                // Attach karakter (jika ada)
                if (!empty($selectedCharacters)) {
                    $akun->characters()->attach($selectedCharacters);
                    $totalCharactersAttached += count($selectedCharacters);
                }

                $totalCreated++;
                $gameCreated++;
            }

            $this->command->info("     ✅ {$gameCreated} akun berhasil dibuat");
        }

        $this->command->info('=====================================');
        $this->command->info("✅ Seeder selesai!");
        $this->command->info("   📊 Total Akun: {$totalCreated}");
        $this->command->info("   📊 Total Relasi Character: {$totalCharactersAttached}");
    }

    /**
     * Generate random catatan
     */
    private function getRandomCatatan(): string
    {
        $catatans = [
            'Login via incognito',
            'Sudah ganti password',
            'Aman untuk dijual',
            'Email sudah diverifikasi',
            'Jangan lupa logout setelah login',
            'Bisa nego harga',
            'Fast response',
            'Garansi 1 minggu'
        ];

        return $catatans[array_rand($catatans)];
    }
}
