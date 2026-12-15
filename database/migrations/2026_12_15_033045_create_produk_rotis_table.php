<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_rotis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')
                ->constrained('kategoris')
                ->restrictOnDelete();
            $table->string('nama_produk');
            $table->decimal('harga_jual', 12, 2);
            $table->integer('stok_harian')->default(0);
            $table->boolean('is_tersedia')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk_rotis');
    }
};
