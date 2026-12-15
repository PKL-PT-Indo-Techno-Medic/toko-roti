<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksis', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_invoice', 50)->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('pelanggan_id')
                ->nullable()
                ->constrained('pelanggans')
                ->nullOnDelete();
            $table->string('tipe_pesanan', 20); // langsung | preorder
            $table->string('status_pesanan', 20)->default('diproses'); // diproses | siap_diambil | selesai | batal
            $table->string('metode_pembayaran', 20); // tunai | qris | transfer
            $table->dateTime('waktu_ambil')->nullable();
            $table->integer('total_item');
            $table->decimal('total_harga', 12, 2);
            $table->decimal('nominal_bayar', 12, 2)->default(0);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->timestamps();

            $table->index(['status_pesanan', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksis');
    }
};
