<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->text('qris_url')->nullable();
            $table->text('qris_string')->nullable();
            $table->string('midtrans_transaction_id', 100)->nullable()->index();
            $table->timestamp('dp_paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropColumn([
                'qris_url',
                'qris_string',
                'midtrans_transaction_id',
                'dp_paid_at',
            ]);
        });
    }
};
