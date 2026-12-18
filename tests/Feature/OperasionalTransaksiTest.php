<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OperasionalTransaksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_and_admin_can_access_pos_and_transaksi_list(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->get('/operasional/pos')->assertRedirect('/login');

        $this->actingAs($kasir)->get('/operasional/pos')->assertOk();
        $this->actingAs($kasir)->get('/operasional/transaksi')->assertOk();

        $this->actingAs($admin)->get('/operasional/pos')->assertOk();
        $this->actingAs($admin)->get('/operasional/transaksi')->assertOk();
    }

    public function test_kasir_can_create_walk_in_pos_transaction_and_decrement_stock(): void
    {
        Queue::fake();

        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Cokelat Lumer',
            'harga_jual' => 12000,
            'stok_harian' => 10,
            'is_tersedia' => true,
        ]);

        $response = $this->actingAs($kasir)->post('/operasional/pos', [
            'tipe_pesanan' => 'langsung',
            'metode_pembayaran' => 'tunai',
            'nominal_bayar' => 50000,
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 2],
            ],
        ]);

        $transaksi = Transaksi::firstOrFail();

        $response->assertRedirect(route('operasional.transaksi.show', $transaksi));

        $this->assertSame($kasir->id, $transaksi->user_id);
        $this->assertSame('selesai', $transaksi->status_pesanan);
        $this->assertEquals(24000, (float) $transaksi->total_harga);
        $this->assertEquals(26000, (float) $transaksi->kembalian);

        $this->assertDatabaseHas('produk_rotis', [
            'id' => $produk->id,
            'stok_harian' => 8,
        ]);

        Queue::assertNothingPushed();
    }

    public function test_marking_order_ready_dispatches_whatsapp_notification(): void
    {
        Queue::fake();

        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $pelanggan = Pelanggan::create([
            'nama' => 'Rina',
            'no_whatsapp' => '6281234567890',
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-20261215-2001',
            'user_id' => null,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'diproses',
            'metode_pembayaran' => 'qris',
            'waktu_ambil' => now()->addHours(2),
            'total_item' => 1,
            'total_harga' => 20000,
            'nominal_bayar' => 20000,
            'kembalian' => 0,
        ]);

        $this->actingAs($kasir)
            ->patch("/operasional/transaksi/{$transaksi->id}/status", [
                'status_pesanan' => 'siap_diambil',
            ])
            ->assertRedirect(route('operasional.transaksi.show', $transaksi))
            ->assertSessionHas('status');

        $this->assertSame('siap_diambil', $transaksi->fresh()->status_pesanan);

        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'notif_siap_ambil',
            'status_kirim' => 'antrean',
        ]);

        Queue::assertPushed(SendWhatsAppJob::class);
    }

    public function test_cancelling_order_restores_stock_once_and_prevents_double_restore(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Butter Croissant',
            'harga_jual' => 18000,
            'stok_harian' => 5,
            'is_tersedia' => true,
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-20261215-2002',
            'user_id' => $admin->id,
            'pelanggan_id' => null,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'diproses',
            'metode_pembayaran' => 'qris',
            'waktu_ambil' => now()->addHours(2),
            'total_item' => 3,
            'total_harga' => 54000,
            'nominal_bayar' => 54000,
            'kembalian' => 0,
        ]);

        DetailTransaksi::create([
            'transaksi_id' => $transaksi->id,
            'produk_roti_id' => $produk->id,
            'jumlah' => 3,
            'harga_satuan' => 18000,
            'subtotal' => 54000,
        ]);

        $this->actingAs($admin)
            ->patch("/operasional/transaksi/{$transaksi->id}/status", [
                'status_pesanan' => 'batal',
            ])
            ->assertSessionHas('status');

        $this->assertSame('batal', $transaksi->fresh()->status_pesanan);
        $this->assertSame(8, $produk->fresh()->stok_harian);

        // Percobaan pembatalan kedua kali harus ditolak dan stok tetap 8
        $this->actingAs($admin)
            ->patch("/operasional/transaksi/{$transaksi->id}/status", [
                'status_pesanan' => 'batal',
            ])
            ->assertSessionHas('error');

        $this->assertSame(8, $produk->fresh()->stok_harian);
    }

    public function test_status_filter_uses_master_options_on_operasional_and_admin_pesanan(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $diproses = Transaksi::create([
            'nomor_invoice' => 'INV-20261218-3001',
            'user_id' => $admin->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'diproses',
            'metode_pembayaran' => 'qris',
            'total_item' => 1,
            'total_harga' => 15000,
            'nominal_bayar' => 15000,
            'kembalian' => 0,
        ]);

        $selesai = Transaksi::create([
            'nomor_invoice' => 'INV-20261218-3002',
            'user_id' => $admin->id,
            'tipe_pesanan' => 'langsung',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'tunai',
            'total_item' => 1,
            'total_harga' => 10000,
            'nominal_bayar' => 10000,
            'kembalian' => 0,
        ]);

        $response = $this->actingAs($admin)->get('/operasional/transaksi?status=diproses');
        $response->assertOk()
            ->assertSee('INV-20261218-3001')
            ->assertDontSee('INV-20261218-3002');

        foreach (Transaksi::statusFilterOptions() as $label) {
            $response->assertSee($label);
        }

        // Mendukung fallback query ?status_pesanan= dan mengabaikan status tidak valid
        $this->actingAs($admin)
            ->get('/operasional/transaksi?status_pesanan=diproses')
            ->assertOk()
            ->assertSee('INV-20261218-3001')
            ->assertDontSee('INV-20261218-3002');

        $this->actingAs($admin)
            ->get('/operasional/transaksi?status=tidak_valid')
            ->assertOk()
            ->assertSee('INV-20261218-3001')
            ->assertSee('INV-20261218-3002');

        $this->actingAs($admin)
            ->get('/admin/pesanan?status_pesanan=diproses')
            ->assertOk()
            ->assertSee('INV-20261218-3001')
            ->assertDontSee('INV-20261218-3002');
    }
}
