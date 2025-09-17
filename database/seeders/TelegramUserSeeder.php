<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TelegramUser;
use App\Models\AreaTelegramMapping;

class TelegramUserSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Sample Telegram Users
        $telegramUsers = [
            [
                'username' => 'ridwan_ds',
                'display_name' => 'Ridwan DS',
                'full_name' => 'Ridwan Dwi Septian',
                'description' => 'TL Wilayah Magelang',
                'is_active' => true,
            ],
            [
                'username' => 'deniuwouwooo',
                'display_name' => 'Deni Wowo',
                'full_name' => 'Deni Wowor',
                'description' => 'TL Wilayah Kebumen',
                'is_active' => true,
            ],
            [
                'username' => 'Mufti135',
                'display_name' => 'Mufti',
                'full_name' => 'Mufti Rahman',
                'description' => 'TL Senior',
                'is_active' => true,
            ],
            [
                'username' => 'admin_tl',
                'display_name' => 'Admin TL',
                'full_name' => 'Administrator TL',
                'description' => 'Administrator Team Lead',
                'is_active' => true,
            ],
            [
                'username' => 'backup_tl',
                'display_name' => 'Backup TL',
                'full_name' => 'Backup Team Lead',
                'description' => 'TL Backup untuk emergency',
                'is_active' => false,
            ],
        ];

        foreach ($telegramUsers as $userData) {
            TelegramUser::create($userData);
        }

        // Sample Area Telegram Mapping
        $areaMappings = [
            [
                'wilayah' => 'Magelang',
                'kecamatan' => 'Banyusari',
                'telegram_usernames' => ['ridwan_ds', 'deniuwouwooo', 'Mufti135'],
                'description' => 'Mapping untuk wilayah Magelang kecamatan Banyusari',
                'is_active' => true,
            ],
            [
                'wilayah' => 'Kebumen',
                'kecamatan' => 'Kota',
                'telegram_usernames' => ['Mufti135'],
                'description' => 'Mapping untuk wilayah Kebumen kecamatan Kota',
                'is_active' => true,
            ],
            [
                'wilayah' => 'Purworejo',
                'kecamatan' => 'Kemiri',
                'telegram_usernames' => ['ridwan_ds', 'admin_tl'],
                'description' => 'Mapping untuk wilayah Purworejo kecamatan Kemiri',
                'is_active' => true,
            ],
        ];

        foreach ($areaMappings as $mappingData) {
            AreaTelegramMapping::create($mappingData);
        }
    }
}
