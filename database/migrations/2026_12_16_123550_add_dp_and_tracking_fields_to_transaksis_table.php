<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            // 1. Ubah user_id menjadi nullable untuk Guest Checkout tanpa login
            $table->foreignId('user_id')->nullable()->change();

            // 2. Identitas lacak acak & catatan pesanan
            $table->string('kode_tracking', 32)->nullable()->unique();
            $table->text('catatan')->nullable();

            // 3. Komponen finansial DP & pelunasan
            $table->decimal('nominal_dp', 12, 2)->default(0);
            $table->decimal('sisa_tagihan', 12, 2)->default(0);
            // belum_bayar | menunggu_verifikasi_dp | dp_lunas | lunas
            $table->string('status_pembayaran', 30)->default('lunas');

            // 4. Data Payment Gateway (Midtrans) & Fallback Transfer Manual
            $table->string('payment_url', 255)->nullable();
            $table->string('snap_token', 255)->nullable();
            $table->string('bukti_dp', 255)->nullable();
            $table->timestamp('batas_bayar_dp')->nullable();

            // Index untuk mempercepat Cron Job pembatalan otomatis setiap menit
            $table->index(['status_pesanan', 'batas_bayar_dp']);
        });

        // Isi kode_tracking untuk transaksi lama agar semua data historis tetap valid
        DB::table('transaksis')->whereNull('kode_tracking')->get()->each(function ($row) {
            DB::table('transaksis')
                ->where('id', $row->id)
                ->update(['kode_tracking' => Str::upper(Str::random(16))]);
        });

        // Tambahkan pengaturan DP default ke tabel pengaturan_tokos
        $defaults = [
            [
                'kunci' => 'persen_dp',
                'nilai' => '50',
                'keterangan' => 'Persentase Down Payment (DP) untuk pesanan mandiri (%)',
            ],
            [
                'kunci' => 'batas_bayar_dp_menit',
                'nilai' => '30',
                'keterangan' => 'Batas waktu pembayaran DP sebelum otomatis batal (menit)',
            ],
            [
                'kunci' => 'rekening_dp_manual',
                'nilai' => 'BCA 1043321819 a.n. Toko Roti Makmur Sejahtera Abadi',
                'keterangan' => 'Info rekening untuk fallback transfer manual DP',
            ],
        ];

        foreach ($defaults as $item) {
            DB::table('pengaturan_tokos')->updateOrInsert(
                ['kunci' => $item['kunci']],
                [
                    'nilai' => $item['nilai'],
                    'keterangan' => $item['keterangan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            $table->dropIndex(['status_pesanan', 'batas_bayar_dp']);
            $table->dropColumn([
                'kode_tracking',
                'catatan',
                'nominal_dp',
                'sisa_tagihan',
                'status_pembayaran',
                'payment_url',
                'snap_token',
                'bukti_dp',
                'batas_bayar_dp',
            ]);
        });
    }
};
