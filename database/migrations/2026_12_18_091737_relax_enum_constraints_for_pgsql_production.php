<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksis', 'metode_pengiriman')) {
                $table->string('metode_pengiriman', 20)->default('ambil_toko');
            }
            if (! Schema::hasColumn('transaksis', 'alamat_pengiriman')) {
                $table->text('alamat_pengiriman')->nullable();
            }
            if (! Schema::hasColumn('transaksis', 'info_operasional')) {
                $table->string('info_operasional', 255)->nullable();
            }
        });

        // 2. Khusus PostgreSQL: lepaskan CHECK constraint enum lama & ubah ke VARCHAR fleksibel
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE transaksis DROP CONSTRAINT IF EXISTS transaksis_status_pesanan_check');
            DB::statement('ALTER TABLE transaksis DROP CONSTRAINT IF EXISTS transaksis_status_pembayaran_check');
            DB::statement('ALTER TABLE transaksis DROP CONSTRAINT IF EXISTS transaksis_metode_pembayaran_check');
            DB::statement('ALTER TABLE transaksis ALTER COLUMN status_pesanan TYPE VARCHAR(30)');
            DB::statement('ALTER TABLE transaksis ALTER COLUMN status_pembayaran TYPE VARCHAR(30)');
            DB::statement('ALTER TABLE transaksis ALTER COLUMN metode_pembayaran TYPE VARCHAR(30)');

            DB::statement('ALTER TABLE whatsapp_logs DROP CONSTRAINT IF EXISTS whatsapp_logs_jenis_pesan_check');
            DB::statement('ALTER TABLE whatsapp_logs DROP CONSTRAINT IF EXISTS whatsapp_logs_status_kirim_check');
            DB::statement('ALTER TABLE whatsapp_logs ALTER COLUMN jenis_pesan TYPE VARCHAR(50)');
            DB::statement('ALTER TABLE whatsapp_logs ALTER COLUMN status_kirim TYPE VARCHAR(30)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // tidak perlu mengembalikan constraints utama
    }
};
