<?php

namespace Database\Seeders;

use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Internal (Admin, Kasir, dan Akun Operasional Pesanan Mandiri)
        $admin = User::updateOrCreate(
            ['email' => 'admin@tokoroti.test'],
            [
                'name' => 'Owner Makmur Sejahtera',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        $kasir = User::updateOrCreate(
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

        // 3. Produk Roti (8 Item + deskripsi & gambar katalog)
        $produkData = [
            [
                $katManis->id,
                'Roti Cokelat Lumer',
                12000,
                25,
                true,
                'Roti manis lembut dengan isian cokelat lumer pilihan.',
                'Dipanggang segar setiap pagi dengan adonan susu lembut dan isian cokelat pekat yang lumer di dalam.',
                '/assets/products/roti-sobek-cokelat-keju.png',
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
                '/assets/figma/product-blueberry-muffins.png',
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
                '/assets/figma/promo-celebration-donut.png',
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
                '/assets/figma/product-sourdough-bread.png',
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
                '/assets/figma/product-sourdough-bread.png',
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
                '/assets/products/almond-croissants.png',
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
                '/assets/figma/product-chocolate-fudge-cake.png',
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
                '/assets/products/bolu-gulung-pandan.png',
                false,
            ],
        ];

        $produkList = [];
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
            $produkList[] = $produk;
        }

        // 4. Pelanggan Dummy
        $pelanggan1 = Pelanggan::firstOrCreate(
            ['no_whatsapp' => '6281234567891'],
            ['nama' => 'Budi Santoso', 'alamat' => 'Jl. Merdeka No. 12']
        );

        $pelanggan2 = Pelanggan::firstOrCreate(
            ['no_whatsapp' => '6281298765432'],
            ['nama' => 'Siti Aminah', 'alamat' => 'Jl. Melati No. 45']
        );

        // 5. Transaksi Contoh (1 selesai, 1 batal) untuk uji Dashboard & Omzet BR-08
        if (Transaksi::count() === 0) {
            $trx1 = Transaksi::create([
                'nomor_invoice' => 'INV-'.now()->format('Ymd').'-0001',
                'user_id' => $kasir->id,
                'pelanggan_id' => $pelanggan1->id,
                'tipe_pesanan' => 'langsung',
                'status_pesanan' => 'selesai',
                'metode_pembayaran' => 'tunai',
                'total_item' => 3,
                'total_harga' => 38000,
                'nominal_bayar' => 50000,
                'kembalian' => 12000,
            ]);

            DetailTransaksi::create([
                'transaksi_id' => $trx1->id,
                'produk_roti_id' => $produkList[0]->id,
                'jumlah' => 2,
                'harga_satuan' => 12000,
                'subtotal' => 24000,
            ]);
            DetailTransaksi::create([
                'transaksi_id' => $trx1->id,
                'produk_roti_id' => $produkList[1]->id,
                'jumlah' => 1,
                'harga_satuan' => 14000,
                'subtotal' => 14000,
            ]);

            WhatsappLog::create([
                'transaksi_id' => $trx1->id,
                'tujuan_nomor' => $pelanggan1->no_whatsapp,
                'jenis_pesan' => 'struk_pembelian',
                'isi_pesan' => "Struk Toko Roti MSA\nInvoice: {$trx1->nomor_invoice}\nTotal: Rp 38.000",
                'status_kirim' => 'gagal',
                'jumlah_percobaan' => 3,
                'response_gateway' => 'Simulasi gagal untuk tes tombol Kirim Ulang',
            ]);

            $trx2 = Transaksi::create([
                'nomor_invoice' => 'INV-'.now()->format('Ymd').'-0002',
                'user_id' => $admin->id,
                'pelanggan_id' => $pelanggan2->id,
                'tipe_pesanan' => 'preorder',
                'status_pesanan' => 'batal',
                'metode_pembayaran' => 'qris',
                'waktu_ambil' => now()->addHours(4),
                'total_item' => 1,
                'total_harga' => 45000,
                'nominal_bayar' => 45000,
                'kembalian' => 0,
            ]);

            DetailTransaksi::create([
                'transaksi_id' => $trx2->id,
                'produk_roti_id' => $produkList[7]->id,
                'jumlah' => 1,
                'harga_satuan' => 45000,
                'subtotal' => 45000,
            ]);
        }
    }
}
