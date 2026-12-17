<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->index(['is_tersedia', 'kategori_id'], 'idx_produk_katalog');
            $table->index('stok_harian', 'idx_produk_stok');
        });

        Schema::table('transaksis', function (Blueprint $table) {
            $table->index(['status_pesanan', 'created_at'], 'idx_trx_status_date');
            $table->index('pelanggan_id', 'idx_trx_pelanggan');
            $table->index('waktu_ambil', 'idx_trx_waktu_ambil');
        });

        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->index('transaksi_id', 'idx_detail_trx');
            $table->index('produk_roti_id', 'idx_detail_produk');
        });

        Schema::table('whatsapp_logs', function (Blueprint $table) {
            $table->index(['transaksi_id', 'created_at'], 'idx_wa_trx');
        });
    }

    public function down(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->dropIndex('idx_produk_katalog');
            $table->dropIndex('idx_produk_stok');
        });
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropIndex('idx_trx_status_date');
            $table->dropIndex('idx_trx_pelanggan');
            $table->dropIndex('idx_trx_waktu_ambil');
        });
        Schema::table('detail_transaksis', function (Blueprint $table) {
            $table->dropIndex('idx_detail_trx');
            $table->dropIndex('idx_detail_produk');
        });
        Schema::table('whatsapp_logs', function (Blueprint $table) {
            $table->dropIndex('idx_wa_trx');
        });
    }
};
