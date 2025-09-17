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
        Schema::create('area_telegram_mapping', function (Blueprint $table) {
            $table->id();
            $table->string('wilayah')->comment('Nama wilayah (contoh: Magelang, Kebumen)');
            $table->string('kecamatan')->comment('Nama kecamatan (contoh: Banyusari)');
            $table->json('telegram_usernames')->comment('Array username telegram untuk area ini');
            $table->boolean('is_active')->default(true)->comment('Status aktif mapping');
            $table->text('description')->nullable()->comment('Deskripsi atau keterangan tambahan');
            $table->timestamps();
            
            // Index untuk performa pencarian
            $table->index(['wilayah', 'kecamatan']);
            $table->unique(['wilayah', 'kecamatan'], 'unique_area');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('area_telegram_mapping');
    }
};
