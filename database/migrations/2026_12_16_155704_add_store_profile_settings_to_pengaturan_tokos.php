<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $profil = [
            [
                'kunci' => 'nama_toko',
                'nilai' => 'Toko Roti Makmur Sejahtera Abadi',
                'keterangan' => 'Nama resmi toko yang tampil di struk & WhatsApp',
            ],
            [
                'kunci' => 'alamat_toko',
                'nilai' => 'Jl. Raya Makmur Sejahtera No. 88, Pusat Kota',
                'keterangan' => 'Alamat lengkap toko untuk pengambilan pesanan',
            ],
            [
                'kunci' => 'kontak_toko',
                'nilai' => '0851-9124-1440',
                'keterangan' => 'Nomor WhatsApp / Telepon Kasir & Layanan Pelanggan',
            ],
            [
                'kunci' => 'link_maps_toko',
                'nilai' => 'https://maps.google.com/?q=Toko+Roti+Makmur+Sejahtera+Abadi',
                'keterangan' => 'Tautan Google Maps lokasi toko (opsional)',
            ],
            [
                'kunci' => 'nama_kasir_default',
                'nilai' => 'Tim Kasir & Dapur MSA',
                'keterangan' => 'Label petugas default untuk transaksi otomatis',
            ],
        ];

        foreach ($profil as $row) {
            DB::table('pengaturan_tokos')->updateOrInsert(
                ['kunci' => $row['kunci']],
                [
                    'nilai' => $row['nilai'],
                    'keterangan' => $row['keterangan'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        Cache::forget('pengaturan_toko.all');
    }

    public function down(): void
    {
        DB::table('pengaturan_tokos')
            ->whereIn('kunci', ['nama_toko', 'alamat_toko', 'kontak_toko', 'link_maps_toko', 'nama_kasir_default'])
            ->delete();

        Cache::forget('pengaturan_toko.all');
    }
};
