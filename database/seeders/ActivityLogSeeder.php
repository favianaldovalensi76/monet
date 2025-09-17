<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $adminUser = User::where('role', 'admin')->first();
        
        if ($adminUser) {
            $activities = [
                [
                    'user_id' => $adminUser->id,
                    'event_type' => 'telegram_user_created',
                    'subject_type' => 'App\Models\TelegramUser',
                    'subject_id' => 1,
                    'description' => 'Menambahkan username Telegram: @ridwan_ds',
                    'properties' => json_encode([
                        'username' => 'ridwan_ds',
                        'display_name' => 'Ridwan DS',
                        'action' => 'create'
                    ]),
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'created_at' => now()->subHours(2),
                    'updated_at' => now()->subHours(2),
                ],
                [
                    'user_id' => $adminUser->id,
                    'event_type' => 'area_mapping_created',
                    'subject_type' => 'App\Models\AreaTelegramMapping',
                    'subject_id' => 1,
                    'description' => 'Membuat mapping area: Magelang - Banyusari',
                    'properties' => json_encode([
                        'wilayah' => 'Magelang',
                        'kecamatan' => 'Banyusari',
                        'telegram_count' => 3,
                        'action' => 'create'
                    ]),
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'created_at' => now()->subHour(),
                    'updated_at' => now()->subHour(),
                ],
                [
                    'user_id' => $adminUser->id,
                    'event_type' => 'telegram_user_updated',
                    'subject_type' => 'App\Models\TelegramUser',
                    'subject_id' => 2,
                    'description' => 'Memperbarui username Telegram: @deniuwouwooo',
                    'properties' => json_encode([
                        'username' => 'deniuwouwooo',
                        'changes' => ['display_name', 'description'],
                        'action' => 'update'
                    ]),
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'created_at' => now()->subMinutes(30),
                    'updated_at' => now()->subMinutes(30),
                ],
            ];

            foreach ($activities as $activity) {
                ActivityLog::create($activity);
            }
        }
    }
}
