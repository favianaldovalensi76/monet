<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bot_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique(); // 'telegram_bot_token', 'default_chat_id', dll
            $table->text('value'); // nilai setting
            $table->string('description')->nullable(); // deskripsi setting
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tabel terpisah untuk grup telegram
        Schema::create('telegram_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // nama grup (misal: "Grup TL Wilayah 1")
            $table->string('chat_id'); // ID chat telegram
            $table->string('description')->nullable(); // deskripsi grup
            $table->boolean('is_default')->default(false); // apakah grup default
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_groups');
        Schema::dropIfExists('bot_settings');
    }
};
