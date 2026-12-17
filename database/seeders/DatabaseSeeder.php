<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\ProdukRoti;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Internal (Admin, Kasir, dan Akun Operasional Pesanan Mandiri)
        User::updateOrCreate(
            ['email' => 'admin@tokoroti.test'],
            [
                'name' => 'Owner Makmur Sejahtera',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@tokoroti.test'],
            [
                'name' => 'Kasir Pagi',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'web-order@tokoroti.test'],
            [
                'name' => 'Operasional Web Order',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        // 2. Kategori Roti
        $katManis = Kategori::firstOrCreate(['nama_kategori' => 'Roti Manis']);
        $katTawar = Kategori::firstOrCreate(['nama_kategori' => 'Roti Tawar']);
        $katPastry = Kategori::firstOrCreate(['nama_kategori' => 'Pastry & Croissant']);
        $katKue = Kategori::firstOrCreate(['nama_kategori' => 'Kue & Tart']);

        // 3. Data Produk Roti Asli Toko (8 Item + deskripsi & aset gambar terkompresi)
        $produkData = [
            [
                $katManis->id,
                'Roti Cokelat Lumer',
                12000,
                25,
                true,
                'Roti manis lembut dengan isian cokelat lumer pilihan.',
                'Dipanggang segar setiap pagi dengan adonan susu lembut dan isian cokelat pekat yang lumer di dalam.',
                '/images/produk/1.jpg',
                false,
            ],
            [
                $katManis->id,
                'Roti Keju Susu',
                13000,
                20,
                true,
                'Roti susu empuk bertabur keju cheddar gurih melimpah.',
                'Perpaduan adonan roti susu yang ringan dengan olesan krim susu manis dan parutan keju cheddar panggang.',
                '/images/produk/2.jpg',
                false,
            ],
            [
                $katManis->id,
                'Roti Abon Sapi Pedas',
                15000,
                15,
                true,
                'Roti gurih dengan topping mayones lembut dan abon sapi pedas.',
                'Roti lembut bergaya bakery klasik dengan lapisan saus spesial dan taburan abon sapi pedas renyah.',
                '/images/produk/3.jpg',
                false,
            ],
            [
                $katTawar->id,
                'Roti Tawar Gandum',
                22000,
                12,
                true,
                'Roti tawar gandum utuh berserat tinggi untuk sarapan sehat.',
                'Dibuat dari campuran tepung gandum utuh dan ragi alami, bertekstur empuk dengan aroma gandum panggang.',
                '/images/produk/4.jpg',
                false,
            ],
            [
                $katTawar->id,
                'Roti Tawar Susu Kupas',
                20000,
                18,
                true,
                'Roti tawar susu tanpa pinggiran, lembut dan praktis.',
                'Roti tawar susu bertekstur halus seperti kapas tanpa kulit luar, cocok untuk roti lapis keluarga.',
                '/images/produk/5.jpg',
                false,
            ],
            [
                $katPastry->id,
                'Butter Croissant',
                18000,
                10,
                true,
                'Pastry berlapis mentega Prancis yang renyah dan harum.',
                'Croissant lipat klasik berbahan mentega murni dengan kerak keemasan renyah dan rongga dalam yang lembut.',
                '/images/produk/6.jpg',
                false,
            ],
            [
                $katPastry->id,
                'Danish Cokelat',
                19000,
                4,
                true,
                'Pastry renyah berlipat isi batangan cokelat panggang.',
                'Adonan danish renyah berlapis-lapis dengan isian cokelat hitam pilihan yang nikmat disantap hangat.',
                '/images/produk/7.jpg',
                false,
            ],
            [
                $katKue->id,
                'Bolu Gulung Pandan',
                45000,
                6,
                true,
                'Bolu pandan wangi bertekstur lembut dengan krim keju gurih.',
                'Dibuat dengan ekstrak daun pandan asli dan olesan buttercream keju gurih, cocok untuk hantaran.',
                '/images/produk/8.jpg',
                false,
            ],
        ];

        foreach ($produkData as [$katId, $nama, $harga, $stok, $tersedia, $singkat, $lengkap, $gambar, $featured]) {
            $produk = ProdukRoti::withTrashed()->firstOrNew(['nama_produk' => $nama]);
            if (! $produk->exists) {
                $produk->stok_harian = $stok;
            }
            $produk->fill([
                'kategori_id' => $katId,
                'harga_jual' => $harga,
                'is_tersedia' => $tersedia,
                'deskripsi_singkat' => $singkat,
                'deskripsi_lengkap' => $lengkap,
                'gambar' => $gambar,
                'is_featured' => $featured,
            ]);
            $produk->save();
        }
    }
}
