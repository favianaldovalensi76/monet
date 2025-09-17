<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create default admin user
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@monnet.com',
            'role' => 'admin',
            'password' => bcrypt('monettelkommgl123'),
        ]);

        // Create sample helpdesk user
        User::factory()->create([
            'name' => 'Helpdesk User',
            'email' => 'helpdesk@monnet.com',
            'role' => 'helpdesk',
            'password' => bcrypt('helpdesk123'),
        ]);

        // Seed bot settings and telegram groups
        $this->call([
            BotSettingSeeder::class,
            TelegramGroupSeeder::class,
        ]);
    }
}
