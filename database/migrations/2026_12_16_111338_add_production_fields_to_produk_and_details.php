<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            // Jika null, produk memakai estimasi_buat_default_jam milik toko (5 jam)
            $table->integer('estimasi_jam_buat')->nullable();
            // Menentukan apakah roti tetap boleh dipesan (Perlu Dibuat) saat stok_harian = 0
            $table->boolean('bisa_dibuat_po')->default(true);
        });

        Schema::table('detail_transaksis', function (Blueprint $table) {
            // Memisahkan porsi ambil dari etalase vs porsi masuk antrean dapur
            $table->integer('jumlah_dari_stok')->default(0);
            $table->integer('jumlah_perlu_dibuat')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->dropColumn(['estimasi_jam_buat', 'bisa_dibuat_po']);
        });

        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->dropColumn(['jumlah_dari_stok', 'jumlah_perlu_dibuat']);
        });
    }
};
