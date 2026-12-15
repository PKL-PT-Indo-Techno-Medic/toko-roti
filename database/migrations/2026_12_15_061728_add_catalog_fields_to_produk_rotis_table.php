<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->text('deskripsi_singkat')->nullable();
            $table->text('deskripsi_lengkap')->nullable();
            $table->string('gambar')->nullable();
            $table->boolean('is_featured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->dropColumn([
                'deskripsi_singkat',
                'deskripsi_lengkap',
                'gambar',
                'is_featured',
            ]);
        });
    }
};
