<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pengaturan_tokos')->updateOrInsert(
            ['kunci' => 'batas_bayar_dp_menit'],
            [
                'nilai' => '5',
                'keterangan' => 'Batas waktu pembayaran QRIS / DP sebelum otomatis batal (menit)',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        Cache::forget('pengaturan_toko.batas_bayar_dp_menit');
    }

    public function down(): void
    {
        DB::table('pengaturan_tokos')
            ->where('kunci', 'batas_bayar_dp_menit')
            ->update(['nilai' => '30', 'updated_at' => now()]);

        Cache::forget('pengaturan_toko.batas_bayar_dp_menit');
    }
};
