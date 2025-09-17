<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TelegramGroup;

class TelegramGroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $groups = [
            [
                'name' => 'Grup TL Witel 1',
                'chat_id' => '-4911709937', // Menggunakan chat ID dari .env
                'description' => 'Grup telegram untuk wilayah telekomunikasi 1',
                'is_default' => true,
                'is_active' => true
            ],
            [
                'name' => 'Grup TL Witel 2',
                'chat_id' => '-4911709938', // Chat ID berbeda untuk grup berbeda
                'description' => 'Grup telegram untuk wilayah telekomunikasi 2',
                'is_default' => false,
                'is_active' => true
            ],
            [
                'name' => 'Grup TL Witel 3',
                'chat_id' => '-4911709939', // Chat ID berbeda untuk grup berbeda
                'description' => 'Grup telegram untuk wilayah telekomunikasi 3',
                'is_default' => false,
                'is_active' => true
            ]
        ];

        foreach ($groups as $group) {
            TelegramGroup::updateOrCreate(
                ['name' => $group['name']],
                $group
            );
        }
    }
}