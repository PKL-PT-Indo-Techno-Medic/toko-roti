<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_tokos', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 80)->unique();
            $table->string('nilai', 255);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Isi nilai awal langsung agar sistem siap pakai tanpa seeder ulang
        DB::table('pengaturan_tokos')->insert([
            [
                'kunci' => 'estimasi_buat_default_jam',
                'nilai' => '5',
                'keterangan' => 'Rata-rata waktu pembuatan roti default (dalam jam)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kunci' => 'jam_buka_toko',
                'nilai' => '08:00',
                'keterangan' => 'Jam buka operasional pengambilan pesanan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kunci' => 'jam_tutup_toko',
                'nilai' => '20:00',
                'keterangan' => 'Jam tutup operasional pengambilan pesanan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_tokos');
    }
};
