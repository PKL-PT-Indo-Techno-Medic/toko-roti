<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksis', 'metode_pengiriman')) {
                // ambil_toko | diantar
                $table->string('metode_pengiriman', 20)->default('ambil_toko');
            }

            if (! Schema::hasColumn('transaksis', 'alamat_pengiriman')) {
                // Snapshot alamat khusus pesanan diantar
                $table->text('alamat_pengiriman')->nullable();
            }

            if (! Schema::hasColumn('transaksis', 'info_operasional')) {
                // Catatan dari kasir (misal: nama kurir / nomor antrean oven)
                $table->string('info_operasional', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $drops = array_values(array_filter([
                Schema::hasColumn('transaksis', 'metode_pengiriman') ? 'metode_pengiriman' : null,
                Schema::hasColumn('transaksis', 'info_operasional') ? 'info_operasional' : null,
            ]));

            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};
