<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KategoriGame;
use App\Models\MasterCharacter;

class CharacterSeeder extends Seeder
{
    public function run(): void
    {

        $games = KategoriGame::all()->keyBy('code');

        $characters = [

            'ML' => [
                ['name' => 'Miya', 'rarity' => 4, 'element' => 'Marksman'],
                ['name' => 'Alucard', 'rarity' => 5, 'element' => 'Fighter'],
                ['name' => 'Ling', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Lancelot', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Gusion', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Fanny', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Hayabusa', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Lesley', 'rarity' => 4, 'element' => 'Marksman'],
                ['name' => 'Layla', 'rarity' => 3, 'element' => 'Marksman'],
                ['name' => 'Karina', 'rarity' => 5, 'element' => 'Assassin'],
                ['name' => 'Chou', 'rarity' => 5, 'element' => 'Fighter'],
                ['name' => 'Franco', 'rarity' => 4, 'element' => 'Tank'],
                ['name' => 'Tigreal', 'rarity' => 4, 'element' => 'Tank'],
                ['name' => 'Claude', 'rarity' => 5, 'element' => 'Marksman'],
                ['name' => 'Beatrix', 'rarity' => 5, 'element' => 'Marksman'],
                ['name' => 'Xavier', 'rarity' => 5, 'element' => 'Mage'],
                ['name' => 'Valir', 'rarity' => 4, 'element' => 'Mage'],
                ['name' => 'Lunox', 'rarity' => 5, 'element' => 'Mage'],
                ['name' => 'Kagura', 'rarity' => 5, 'element' => 'Mage'],
                ['name' => 'Yu Zhong', 'rarity' => 5, 'element' => 'Fighter'],
            ],

            'WUWA' => [
                ['name' => 'Jiyan', 'rarity' => 5, 'element' => 'Aero'],
                ['name' => 'Yinlin', 'rarity' => 5, 'element' => 'Electro'],
                ['name' => 'Calcharo', 'rarity' => 5, 'element' => 'Electro'],
                ['name' => 'Encore', 'rarity' => 5, 'element' => 'Fusion'],
                ['name' => 'Verina', 'rarity' => 5, 'element' => 'Spectro'],
                ['name' => 'Rover', 'rarity' => 5, 'element' => 'Spectro'],
                ['name' => 'Yangyang', 'rarity' => 4, 'element' => 'Aero'],
                ['name' => 'Chixia', 'rarity' => 4, 'element' => 'Fusion'],
                ['name' => 'Baizhi', 'rarity' => 4, 'element' => 'Glacio'],
                ['name' => 'Danjin', 'rarity' => 4, 'element' => 'Havoc'],
                ['name' => 'Mortefi', 'rarity' => 4, 'element' => 'Fusion'],
                ['name' => 'Taoqi', 'rarity' => 4, 'element' => 'Havoc'],
            ],

            'GENSHIN' => [
                ['name' => 'Diluc', 'rarity' => 5, 'element' => 'Pyro'],
                ['name' => 'Raiden Shogun', 'rarity' => 5, 'element' => 'Electro'],
                ['name' => 'Hu Tao', 'rarity' => 5, 'element' => 'Pyro'],
                ['name' => 'Zhongli', 'rarity' => 5, 'element' => 'Geo'],
                ['name' => 'Venti', 'rarity' => 5, 'element' => 'Anemo'],
                ['name' => 'Xiao', 'rarity' => 5, 'element' => 'Anemo'],
                ['name' => 'Ayaka', 'rarity' => 5, 'element' => 'Cryo'],
                ['name' => 'Ganyu', 'rarity' => 5, 'element' => 'Cryo'],
                ['name' => 'Keqing', 'rarity' => 5, 'element' => 'Electro'],
                ['name' => 'Nahida', 'rarity' => 5, 'element' => 'Dendro'],
                ['name' => 'Klee', 'rarity' => 5, 'element' => 'Pyro'],
                ['name' => 'Albedo', 'rarity' => 5, 'element' => 'Geo'],
                ['name' => 'Bennett', 'rarity' => 4, 'element' => 'Pyro'],
                ['name' => 'Xiangling', 'rarity' => 4, 'element' => 'Pyro'],
                ['name' => 'Barbara', 'rarity' => 4, 'element' => 'Hydro'],
                ['name' => 'Sucrose', 'rarity' => 4, 'element' => 'Anemo'],
                ['name' => 'Fischl', 'rarity' => 4, 'element' => 'Electro'],
            ],

            'FF' => [
                ['name' => 'Alok', 'rarity' => 5, 'element' => 'Support'],
                ['name' => 'K', 'rarity' => 5, 'element' => 'Support'],
                ['name' => 'Skyler', 'rarity' => 5, 'element' => 'Support'],
                ['name' => 'Chrono', 'rarity' => 5, 'element' => 'Defense'],
                ['name' => 'Kelly', 'rarity' => 4, 'element' => 'Speed'],
                ['name' => 'Hayato', 'rarity' => 4, 'element' => 'Attack'],
                ['name' => 'Moco', 'rarity' => 4, 'element' => 'Hacker'],
                ['name' => 'Shirou', 'rarity' => 4, 'element' => 'Defense'],
                ['name' => 'Dasha', 'rarity' => 4, 'element' => 'Control'],
                ['name' => 'Jota', 'rarity' => 4, 'element' => 'Attack'],
            ],

        ];

        foreach ($characters as $gameCode => $charList) {

            if (!isset($games[$gameCode])) {
                continue;
            }

            $game = $games[$gameCode];

            foreach ($charList as $char) {

                MasterCharacter::create([
                    'game_id' => $game->id,
                    'name' => $char['name'],
                    'rarity' => $char['rarity'],
                    'element' => $char['element'],
                    'is_active' => true
                ]);
            }
        }
    }
}
