<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\PengaturanToko;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProduksiAndLeadTimeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_can_manage_produksi_settings_and_product_lead_times_and_kasir_is_forbidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)->get('/admin/produksi')->assertForbidden();

        $kategori = Kategori::create(['nama_kategori' => 'Roti Artisan']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Sourdough Country',
            'harga_jual' => 35000,
            'stok_harian' => 0,
            'is_tersedia' => true,
            'bisa_dibuat_po' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/produksi')
            ->assertOk()
            ->assertSee('Manajemen Pembuatan Roti & Antrean Dapur')
            ->assertSee('Sourdough Country');

        $this->actingAs($admin)
            ->put('/admin/produksi/pengaturan', [
                'estimasi_buat_default_jam' => 6,
                'jam_buka_toko' => '07:30',
                'jam_tutup_toko' => '21:00',
            ])
            ->assertRedirect(route('admin.produksi.index'));

        $this->assertSame(6, PengaturanToko::defaultEstimasiJam());
        $this->assertSame('07:30', PengaturanToko::getValue('jam_buka_toko'));

        $this->actingAs($admin)
            ->put('/admin/produksi/produk', [
                'produk' => [
                    $produk->id => [
                        'estimasi_jam_buat' => '4',
                        'bisa_dibuat_po' => '1',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.produksi.index'));

        $produk->refresh();
        $this->assertSame(4, $produk->estimasi_jam_buat);
        $this->assertTrue($produk->bisa_dibuat_po);
    }

    public function test_checkout_splits_stock_and_enforces_lead_time_and_appears_in_kitchen_queue(): void
    {
        Queue::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));

        PengaturanToko::setValue('jam_buka_toko', '07:00');
        PengaturanToko::setValue('jam_tutup_toko', '21:00');
        PengaturanToko::setValue('estimasi_buat_default_jam', '5');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Almond Croissant',
            'harga_jual' => 22000,
            'stok_harian' => 3,
            'is_tersedia' => true,
            'estimasi_jam_buat' => 5,
            'bisa_dibuat_po' => true,
        ]);

        // Pickup too early (only 2 hours ahead when 5 hours required) must fail
        $this->postJson('/pesanan/checkout', [
            'nama' => 'Sari Dewi',
            'no_whatsapp' => '081234567890',
            'tipe_pesanan' => 'preorder',
            'waktu_ambil' => '2026-12-16 11:00',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 5],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['waktu_ambil']);

        $this->assertSame(3, $produk->fresh()->stok_harian);

        // Valid pickup time (6 hours ahead -> 15:00) succeeds and splits 3 from stock + 2 to bake
        $response = $this->postJson('/pesanan/checkout', [
            'nama' => 'Sari Dewi',
            'no_whatsapp' => '081234567890',
            'tipe_pesanan' => 'preorder',
            'waktu_ambil' => '2026-12-16 15:00',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('order.tipe_pesanan', 'preorder')
            ->assertJsonPath('order.items.0.jumlah_dari_stok', 3)
            ->assertJsonPath('order.items.0.jumlah_perlu_dibuat', 2)
            ->assertJsonPath('stocks.0.stok_harian', 0)
            ->assertJsonPath('stocks.0.status_ketersediaan', 'perlu_dibuat');

        $this->assertSame(0, $produk->fresh()->stok_harian);

        $detail = DetailTransaksi::firstOrFail();
        $this->assertSame(3, $detail->jumlah_dari_stok);
        $this->assertSame(2, $detail->jumlah_perlu_dibuat);

        // Appears in Admin kitchen queue
        $this->actingAs($admin)
            ->get('/admin/produksi')
            ->assertOk()
            ->assertSee('Almond Croissant')
            ->assertSee('2 pcs')
            ->assertSee('Sari Dewi');

        // Cancelling restores only jumlah_dari_stok (3), not 5
        $transaksi = Transaksi::firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'batal',
            ])
            ->assertRedirect();

        $this->assertSame(3, $produk->fresh()->stok_harian);
        Queue::assertPushed(SendWhatsAppJob::class);
    }
}
