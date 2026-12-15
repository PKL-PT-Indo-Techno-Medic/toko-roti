<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')
                ->nullable()
                ->constrained('transaksis')
                ->nullOnDelete();
            $table->string('tujuan_nomor', 25);
            $table->string('jenis_pesan', 30); // struk_pembelian | notif_siap_ambil | rekap_harian | webhook_masuk
            $table->text('isi_pesan');
            $table->string('status_kirim', 20)->default('antrean'); // antrean | terkirim | gagal
            $table->integer('jumlah_percobaan')->default(0);
            $table->text('response_gateway')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_logs');
    }
};
