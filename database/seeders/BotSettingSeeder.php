<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\BotSetting;

class BotSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'telegram_bot_token',
                'value' => '8400031612:AAFNCaIjpsNnVAX013-v0uaNvn9BNfagT1A', // Token langsung dari .env
                'description' => 'Token bot Telegram untuk mengirim pesan'
            ],
            [
                'key' => 'default_chat_id',
                'value' => '-4911709937', // Chat ID default dari .env
                'description' => 'Chat ID default untuk mengirim laporan'
            ],
            [
                'key' => 'auto_send_reports',
                'value' => '1',
                'description' => 'Aktifkan pengiriman laporan otomatis'
            ],
            [
                'key' => 'send_time',
                'value' => '08:00:00',
                'description' => 'Waktu pengiriman laporan otomatis'
            ],
            [
                'key' => 'timezone',
                'value' => 'Asia/Jakarta',
                'description' => 'Zona waktu untuk pengiriman laporan'
            ],
            [
                'key' => 'bot_name',
                'value' => 'MonnetBot',
                'description' => 'Nama bot untuk identifikasi'
            ]
        ];

        foreach ($settings as $setting) {
            BotSetting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'description' => $setting['description'],
                    'is_active' => true
                ]
            );
        }
    }
}