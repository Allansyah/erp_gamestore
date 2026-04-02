<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterSimpan;

class MasterSimpanSeeder extends Seeder
{
    public function run(): void
    {
        $profiles = [
            [
                'name' => 'Chrome Profile 1',
                'code' => 'CP1',
                'description' => 'Profile chrome untuk akun utama'
            ],
            [
                'name' => 'Chrome Profile 2',
                'code' => 'CP2',
                'description' => 'Profile chrome untuk akun cadangan'
            ],
            [
                'name' => 'Chrome Profile 3',
                'code' => 'CP3',
                'description' => 'Profile chrome untuk toko akun'
            ],
        ];

        foreach ($profiles as $profile) {
            MasterSimpan::create($profile);
        }
    }
}
