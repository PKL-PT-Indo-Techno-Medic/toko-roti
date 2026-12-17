<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk_gambars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_roti_id')->unique()->constrained('produk_rotis')->cascadeOnDelete();
            $table->string('mime_type', 50)->default('image/webp');
            $table->longText('data_base64');
            $table->integer('file_size')->default(0);
            $table->timestamps();
        });

        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->timestamp('gambar_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('produk_rotis', function (Blueprint $table) {
            $table->dropColumn('gambar_updated_at');
        });
        Schema::dropIfExists('produk_gambars');
    }
};
