<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\PengaturanToko;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WhatsappLog;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DpAndTrackingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_checkout_dp_reserves_stock_logs_wa_and_excludes_from_laporan_omzet(): void
    {
        config(['services.whatsapp.mock' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));

        PengaturanToko::setValue('persen_dp', '50');
        PengaturanToko::setValue('batas_bayar_dp_menit', '30');
        PengaturanToko::setValue('jam_buka_toko', '07:00');
        PengaturanToko::setValue('jam_tutup_toko', '21:00');
        PengaturanToko::setValue('rekening_dp_manual', 'BCA 1234567890 a.n. Toko Roti MSA');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Croissant Almond',
            'harga_jual' => 20000,
            'stok_harian' => 2,
            'is_tersedia' => true,
            'estimasi_jam_buat' => 4,
            'bisa_dibuat_po' => true,
        ]);

        // Pickup terlalu cepat (< 4 jam) harus ditolak
        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'waktu_ambil' => '2026-12-16 11:00',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 5],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['waktu_ambil']);

        // Pickup valid (5 jam ke depan)
        $response = $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'waktu_ambil' => '2026-12-16 14:00',
            'catatan' => 'Tanpa kacang tambahan',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 5],
            ],
        ]);

        $transaksi = Transaksi::firstOrFail();

        $response->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('kode_tracking', $transaksi->kode_tracking)
            ->assertJsonPath('redirect_url', route('lacak.show', $transaksi->kode_tracking));

        $this->assertSame('menunggu_dp', $transaksi->status_pesanan);
        $this->assertSame('belum_bayar', $transaksi->status_pembayaran);
        $this->assertEquals(100000, (float) $transaksi->total_harga);
        $this->assertEquals(50000, (float) $transaksi->nominal_dp);
        $this->assertEquals(50000, (float) $transaksi->sisa_tagihan);
        $this->assertSame(32, strlen($transaksi->kode_tracking));
        $this->assertSame(0, $produk->fresh()->stok_harian);

        $detail = DetailTransaksi::firstOrFail();
        $this->assertSame(2, $detail->jumlah_dari_stok);
        $this->assertSame(3, $detail->jumlah_perlu_dibuat);

        $this->assertDatabaseHas('pelanggans', [
            'no_whatsapp' => '6281234567890',
            'nama' => 'Budi Santoso',
        ]);

        // Pesan WA ke-1 (tagihan_dp) tercatat di whatsapp_logs
        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => '6281234567890',
            'jenis_pesan' => 'tagihan_dp',
            'status_kirim' => 'terkirim',
        ]);

        // Halaman lacak dapat diakses tanpa login
        $this->get(route('lacak.show', $transaksi->kode_tracking))
            ->assertOk()
            ->assertSee($transaksi->nomor_invoice)
            ->assertSee('Menunggu DP')
            ->assertSee('50.000')
            ->assertSee('BCA 1234567890')
            ->assertSee('3 pcs dibuat fresh oleh dapur');

        // /admin/laporan: transaksi menunggu_dp TIDAK ikut menambah Omzet Tercatat
        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertViewHas('omzetTercatat', fn ($omzet) => (float) $omzet === 0.0);
    }

    public function test_manual_dp_proof_verifikasi_dapur_notif_siap_ambil_and_pelunasan_end_to_end(): void
    {
        config(['services.whatsapp.mock' => true]);
        Storage::fake('public');
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00', 'Asia/Jakarta'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Sobek Cokelat',
            'harga_jual' => 30000,
            'stok_harian' => 1,
            'is_tersedia' => true,
            'estimasi_jam_buat' => 3,
            'bisa_dibuat_po' => true,
        ]);

        // Pesan 3 pcs -> 1 dari stok, 2 perlu dibuat (total 90.000, DP 45.000, sisa 45.000)
        $this->post(route('publik.checkout.store'), [
            'nama' => 'Siti Aminah',
            'no_whatsapp' => '081298765432',
            'waktu_ambil' => '2026-12-16 14:00',
            'items' => [
                ['produk_roti_id' => $produk->id, 'jumlah' => 3],
            ],
        ])->assertRedirect();

        $transaksi = Transaksi::firstOrFail();

        // 1. Unggah bukti transfer manual di /lacak/{kode_tracking}
        $file = UploadedFile::fake()->image('bukti-tf.jpg');
        $this->post(route('lacak.upload-dp', $transaksi->kode_tracking), [
            'bukti_dp' => $file,
        ])->assertRedirect()->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame('menunggu_verifikasi_dp', $transaksi->status_pembayaran);
        $this->assertNotNull($transaksi->bukti_dp);
        Storage::disk('public')->assertExists($transaksi->bukti_dp);

        // /admin/pesanan menampilkan link Lihat Bukti DP dan tombol Verifikasi DP Lunas
        $this->actingAs($admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Lihat Bukti DP')
            ->assertSee('Verifikasi DP Lunas');

        // 2. Admin klik Verifikasi DP Lunas
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.verifikasi-dp', $transaksi))
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame('diproses', $transaksi->status_pesanan);
        $this->assertSame('dp_lunas', $transaksi->status_pembayaran);

        // Masuk ke Antrean Dapur (/admin/produksi)
        $this->actingAs($admin)
            ->get(route('admin.produksi.index'))
            ->assertOk()
            ->assertSee('Roti Sobek Cokelat')
            ->assertSee('2 pcs')
            ->assertSee('Siti Aminah');

        // Pesan WA ke-2 (struk_pembelian) terkirim berisi info DP & link lacak
        $wa2 = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'struk_pembelian')
            ->firstOrFail();
        $this->assertSame('terkirim', $wa2->status_kirim);
        $this->assertStringContainsString('DP LUNAS!', $wa2->isi_pesan);
        $this->assertStringContainsString(route('lacak.show', $transaksi->kode_tracking), $wa2->isi_pesan);

        // 3. Admin klik Siap Diambil (+WA) -> WA ke-3 mencantumkan sisa_tagihan persis
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'siap_diambil',
            ])
            ->assertRedirect();

        $wa3 = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'notif_siap_ambil')
            ->firstOrFail();
        $this->assertSame('terkirim', $wa3->status_kirim);
        $this->assertStringContainsString('Sisa pelunasan saat ambil: *Rp 45.000*', $wa3->isi_pesan);

        // 4. Kasir klik Lunasi Sisa saat pelanggan mengambil roti
        $this->actingAs($kasir)
            ->patch(route('kasir.pesanan.pelunasan', $transaksi), [
                'nominal_pelunasan' => 50000,
                'metode_pelunasan' => 'tunai',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame('selesai', $transaksi->status_pesanan);
        $this->assertSame('lunas', $transaksi->status_pembayaran);
        $this->assertEquals(0, (float) $transaksi->sisa_tagihan);
        $this->assertEquals(5000, (float) $transaksi->kembalian);
        $this->assertEquals(95000, (float) $transaksi->nominal_bayar);

        // Halaman /lacak/{kode_tracking} menampilkan status Selesai & lunas (uppercase LUNAS)
        $this->get(route('lacak.show', $transaksi->kode_tracking))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('lunas');
    }

    public function test_midtrans_snap_token_and_webhook_verifies_signature_and_sends_wa_invoice(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.client_key' => 'Mid-client-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-12345',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-12345',
            ], 201),
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Sourdough',
            'harga_jual' => 40000,
            'stok_harian' => 1,
            'is_tersedia' => true,
            'estimasi_jam_buat' => 4,
            'bisa_dibuat_po' => true,
        ]);

        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Andi',
            'no_whatsapp' => '081211112222',
            'waktu_ambil' => now()->addHours(5)->format('Y-m-d H:i'),
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame('snap-token-12345', $transaksi->snap_token);

        // Halaman lacak menampilkan tombol Bayar DP Otomatis Midtrans
        $this->get(route('lacak.show', $transaksi->kode_tracking))
            ->assertOk()
            ->assertSee('Bayar DP Otomatis (QRIS / Virtual Account)');

        $orderId = $transaksi->nomor_invoice;
        $statusCode = '200';
        $grossAmount = '40000.00';

        // Signature salah ditolak 403
        $this->postJson('/api/webhook/payment', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // Signature SHA-512 valid
        $validSig = hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-TESTKEY');
        $this->postJson('/api/webhook/payment', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSig,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertOk();

        $transaksi->refresh();
        $this->assertSame('diproses', $transaksi->status_pesanan);
        $this->assertSame('dp_lunas', $transaksi->status_pembayaran);

        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'struk_pembelian',
            'status_kirim' => 'terkirim',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.produksi.index'))
            ->assertOk()
            ->assertSee('Sourdough')
            ->assertSee('1 pcs');
    }

    public function test_cron_cancels_expired_orders_and_restores_only_reserved_stock(): void
    {
        Queue::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00:00', 'Asia/Jakarta'));

        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Danish Raisin',
            'harga_jual' => 25000,
            'stok_harian' => 2,
            'is_tersedia' => true,
            'estimasi_jam_buat' => 3,
            'bisa_dibuat_po' => true,
        ]);

        // Pesan 5 pcs -> 2 dari stok, 3 dibuat dapur; stok sementara jadi 0
        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Dewi',
            'no_whatsapp' => '081233334444',
            'waktu_ambil' => '2026-12-16 14:00',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 5]],
        ])->assertCreated();

        $this->assertSame(0, $produk->fresh()->stok_harian);

        // Sebelum batas waktu (20 menit kemudian), cron tidak membatalkan
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:20:00', 'Asia/Jakarta'));
        $this->artisan('tokoroti:cancel-expired-orders')
            ->expectsOutputToContain('Total dibatalkan: 0.')
            ->assertSuccessful();
        $this->assertSame('menunggu_dp', Transaksi::firstOrFail()->status_pesanan);

        // Setelah batas waktu (35 menit kemudian), cron membatalkan & mengembalikan 2 stok (bukan 5)
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:35:00', 'Asia/Jakarta'));
        $this->artisan('tokoroti:cancel-expired-orders')
            ->expectsOutputToContain('Total dibatalkan: 1.')
            ->assertSuccessful();

        $this->assertSame('batal', Transaksi::firstOrFail()->status_pesanan);
        $this->assertSame(2, $produk->fresh()->stok_harian);
    }
}
