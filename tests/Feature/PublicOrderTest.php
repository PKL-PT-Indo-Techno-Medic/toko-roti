<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppJob;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PublicOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_and_catalog_endpoint_load_products_from_database(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);

        ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Sourdough DB',
            'deskripsi_singkat' => 'Roti segar dari database',
            'deskripsi_lengkap' => 'Deskripsi lengkap dari database',
            'gambar' => '/assets/figma/product-sourdough-bread.png',
            'harga_jual' => 38000,
            'stok_harian' => 14,
            'is_tersedia' => true,
            'is_featured' => false,
        ]);

        $softDeleted = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Produk Terhapus',
            'harga_jual' => 15000,
            'stok_harian' => 5,
            'is_tersedia' => true,
        ]);
        $softDeleted->delete();

        $this->get('/')
            ->assertOk()
            ->assertSee('Roti Sourdough DB')
            ->assertDontSee('Produk Terhapus');

        $this->getJson('/pesanan/katalog')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.nama_produk', 'Roti Sourdough DB')
            ->assertJsonPath('products.0.kategori_nama', 'Roti Manis');
    }

    public function test_customer_can_checkout_preorder_qris_and_decrement_stock_atomically(): void
    {
        Queue::fake();

        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Cokelat Lumer',
            'harga_jual' => 12000,
            'stok_harian' => 10,
            'is_tersedia' => true,
        ]);

        $response = $this->postJson('/pesanan/checkout', [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'tipe_pesanan' => 'preorder',
            'waktu_ambil' => now()->addHours(2)->format('Y-m-d H:i'),
            'metode_pembayaran' => 'qris',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 3],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('order.pelanggan.no_whatsapp', '6281234567890')
            ->assertJsonPath('order.status_pesanan', 'diproses')
            ->assertJsonPath('order.total_item', 3)
            ->assertJsonPath('order.total_harga', 36000)
            ->assertJsonPath('order.kembalian', 0)
            ->assertJsonPath('stocks.0.stok_harian', 7);

        $this->assertDatabaseHas('pelanggans', [
            'no_whatsapp' => '6281234567890',
            'nama' => 'Budi Santoso',
        ]);

        $this->assertDatabaseHas('transaksis', [
            'user_id' => null,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'diproses',
            'metode_pembayaran' => 'qris',
            'total_item' => 3,
            'total_harga' => 36000,
        ]);

        $this->assertDatabaseHas('produk_rotis', [
            'id' => $produk->id,
            'stok_harian' => 7,
        ]);

        $this->assertDatabaseHas('whatsapp_logs', [
            'tujuan_nomor' => '6281234567890',
            'jenis_pesan' => 'struk_pembelian',
            'status_kirim' => 'antrean',
        ]);

        Queue::assertPushed(SendWhatsAppJob::class);
    }

    public function test_customer_can_checkout_kurir_with_cash_payment_and_change(): void
    {
        Queue::fake();

        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Butter Croissant',
            'harga_jual' => 18000,
            'stok_harian' => 5,
            'is_tersedia' => true,
        ]);

        $response = $this->postJson('/pesanan/checkout', [
            'nama' => 'Siti Aminah',
            'no_whatsapp' => '6281298765432',
            'tipe_pesanan' => 'kurir',
            'alamat' => 'Jl. Melati No. 45, Kec. Coblong, Bandung',
            'metode_pembayaran' => 'tunai',
            'nominal_bayar' => 50000,
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 2],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('order.alamat_pengiriman', 'Jl. Melati No. 45, Kec. Coblong, Bandung')
            ->assertJsonPath('order.total_harga', 36000)
            ->assertJsonPath('order.nominal_bayar', 50000)
            ->assertJsonPath('order.kembalian', 14000);
    }

    public function test_checkout_rolls_back_when_stock_is_insufficient(): void
    {
        Queue::fake();

        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        $produkA = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Produk Cukup',
            'harga_jual' => 10000,
            'stok_harian' => 10,
            'is_tersedia' => true,
        ]);
        $produkB = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Produk Terbatas',
            'harga_jual' => 20000,
            'stok_harian' => 1,
            'is_tersedia' => true,
            'bisa_dibuat_po' => false,
        ]);

        $this->postJson('/pesanan/checkout', [
            'nama' => 'Andi Wijaya',
            'no_whatsapp' => '081234567899',
            'tipe_pesanan' => 'preorder',
            'waktu_ambil' => now()->addHours(2)->format('Y-m-d H:i'),
            'metode_pembayaran' => 'qris',
            'items' => [
                ['produk_roti_id' => $produkA->id, 'jumlah' => 2],
                ['produk_roti_id' => $produkB->id, 'jumlah' => 3],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);

        $this->assertDatabaseCount('transaksis', 0);
        $this->assertDatabaseHas('produk_rotis', ['id' => $produkA->id, 'stok_harian' => 10]);
        $this->assertDatabaseHas('produk_rotis', ['id' => $produkB->id, 'stok_harian' => 1]);
        Queue::assertNothingPushed();
    }

    public function test_public_order_status_lookup_returns_invoice_and_handles_missing_invoice(): void
    {
        $pelanggan = Pelanggan::create([
            'nama' => 'Budi',
            'no_whatsapp' => '6281234567891',
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-20261215-0099',
            'user_id' => null,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'siap_diambil',
            'metode_pembayaran' => 'qris',
            'waktu_ambil' => '2026-12-15 15:00:00',
            'total_item' => 1,
            'total_harga' => 25000,
            'nominal_bayar' => 25000,
            'kembalian' => 0,
        ]);

        WhatsappLog::create([
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => '6281234567891',
            'jenis_pesan' => 'notif_siap_ambil',
            'isi_pesan' => 'Pesanan siap diambil',
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'sent_at' => now(),
        ]);

        $this->getJson('/pesanan/status?invoice=inv-20261215-0099')
            ->assertOk()
            ->assertJsonPath('order.nomor_invoice', 'INV-20261215-0099')
            ->assertJsonPath('order.status_pesanan', 'siap_diambil')
            ->assertJsonPath('order.whatsapp_logs.0.jenis_pesan', 'notif_siap_ambil');

        $this->getJson('/pesanan/status?invoice=INV-TIDAK-ADA')
            ->assertNotFound();

        $this->getJson('/pesanan/status')
            ->assertUnprocessable();
    }
}
