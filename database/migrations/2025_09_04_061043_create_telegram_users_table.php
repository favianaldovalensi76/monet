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
        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique()->comment('Username Telegram (tanpa @)');
            $table->string('display_name')->nullable()->comment('Nama tampilan untuk username');
            $table->string('full_name')->nullable()->comment('Nama lengkap TL');
            $table->boolean('is_active')->default(true)->comment('Status aktif username');
            $table->text('description')->nullable()->comment('Deskripsi atau keterangan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_users');
    }
};
