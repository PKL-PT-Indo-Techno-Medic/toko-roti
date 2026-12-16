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

    public function test_online_checkout_rejects_tunai_and_succeeds_without_waktu_ambil_blocker(): void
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

        // Landing page checkout modal hanya memuat QRIS & Transfer Bank (tidak ada Tunai / input waktu_ambil)
        $this->get('/')
            ->assertOk()
            ->assertSee('Ambil di Toko')
            ->assertSee('Diantar Kurir')
            ->assertSee('Transfer Bank')
            ->assertDontSee('Nominal Uang Tunai');

        // 1. Pembayaran 'tunai' pada jalur online wajib ditolak (422)
        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'tunai',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['metode_pembayaran']);

        // 2. Pengiriman 'diantar' tanpa alamat lengkap wajib ditolak (422)
        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'metode_pengiriman' => 'diantar',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['alamat']);

        // 3. Checkout 'ambil_toko' TANPA waktu_ambil langsung sukses (tanpa blocker 15 menit!)
        $response = $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '081234567890',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'catatan' => 'Tanpa kacang tambahan',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 5]],
        ]);

        $transaksi = Transaksi::firstOrFail();

        $response->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('kode_tracking', $transaksi->kode_tracking)
            ->assertJsonPath('redirect_url', route('lacak.show', $transaksi->kode_tracking));

        $this->assertSame('ambil_toko', $transaksi->metode_pengiriman);
        $this->assertSame('menunggu_dp', $transaksi->status_pesanan);
        $this->assertSame('belum_bayar', $transaksi->status_pembayaran);
        $this->assertEquals(100000, (float) $transaksi->total_harga);
        $this->assertEquals(50000, (float) $transaksi->nominal_dp);
        $this->assertEquals(50000, (float) $transaksi->sisa_tagihan);
        $this->assertSame(0, $produk->fresh()->stok_harian);

        $detail = DetailTransaksi::firstOrFail();
        $this->assertSame(2, $detail->jumlah_dari_stok);
        $this->assertSame(3, $detail->jumlah_perlu_dibuat);

        // WA #1 (tagihan_dp) tercatat di whatsapp_logs
        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => '6281234567890',
            'jenis_pesan' => 'tagihan_dp',
            'status_kirim' => 'terkirim',
        ]);

        // /admin/laporan: transaksi menunggu_dp TIDAK masuk Omzet Tercatat
        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertViewHas('omzetTercatat', fn ($omzet) => (float) $omzet === 0.0);
    }

    public function test_diantar_branch_with_dapur_ramai_antrean_kasir_estimate_and_courier_wa(): void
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

        // Checkout Diantar Kurir tanpa input waktu_ambil
        $this->post(route('publik.checkout.store'), [
            'nama' => 'Siti Aminah',
            'no_whatsapp' => '081298765432',
            'metode_pengiriman' => 'diantar',
            'metode_pembayaran' => 'transfer',
            'alamat' => 'Jl. Kaliurang KM 7 No. 12, Sleman, Yogyakarta',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 3]],
        ])->assertRedirect();

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame('diantar', $transaksi->metode_pengiriman);
        $this->assertSame('Jl. Kaliurang KM 7 No. 12, Sleman, Yogyakarta', $transaksi->alamat_pengiriman);

        // Upload bukti DP manual
        $this->post(route('lacak.upload-dp', $transaksi->kode_tracking), [
            'bukti_dp' => UploadedFile::fake()->image('bukti-tf.jpg'),
        ])->assertRedirect()->assertSessionHas('success');

        // Admin verifikasi DP saat dapur ramai + menyetel estimasi siap
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.verifikasi-dp', $transaksi), [
                'dapur_ramai' => '1',
                'waktu_ambil' => '2026-12-16 15:30',
                'info_operasional' => 'Antrean Oven #2',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi->refresh();
        $this->assertSame('masuk_antrean', $transaksi->status_pesanan);
        $this->assertSame('dp_lunas', $transaksi->status_pembayaran);
        $this->assertSame('2026-12-16 15:30', $transaksi->waktu_ambil->format('Y-m-d H:i'));
        $this->assertSame('Antrean Oven #2', $transaksi->info_operasional);

        // WA Antrean mencatat estimasi dari kasir, rincian item, nama kasir, dan alamat toko
        $waAntrean = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'notif_antrean')
            ->firstOrFail();
        $this->assertStringContainsString('ANTREAN DAPUR', $waAntrean->isi_pesan);
        $this->assertStringContainsString('16 Dec 2026, 15:30 WIB', $waAntrean->isi_pesan);
        $this->assertStringContainsString('Roti Sobek Cokelat', $waAntrean->isi_pesan);
        $this->assertStringContainsString($admin->name, $waAntrean->isi_pesan);
        $this->assertStringContainsString('Alamat Toko', $waAntrean->isi_pesan);

        // Masuk Antrean Dapur (/admin/produksi) & terhitung sebagai omzet sah
        $this->actingAs($admin)
            ->get(route('admin.produksi.index'))
            ->assertOk()
            ->assertSee('Roti Sobek Cokelat')
            ->assertSee('2 pcs');

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertViewHas('omzetTercatat', fn ($omzet) => (float) $omzet === 90000.0);

        // Pindah ke Persiapan & Baking (diproses)
        $this->actingAs($kasir)
            ->patch(route('operasional.transaksi.update-status', $transaksi), [
                'status_pesanan' => 'diproses',
                'waktu_ambil' => '2026-12-16 15:45',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'notif_baking',
            'status_kirim' => 'terkirim',
        ]);

        // Strict Branching Guard: pesanan 'diantar' TIDAK BOLEH masuk ke 'siap_diambil'
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'siap_diambil',
            ])
            ->assertSessionHasErrors('status_pesanan');

        // Pindah ke Sedang Diantar (dikirim) dengan nama kurir
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'dikirim',
                'info_operasional' => 'Kurir Mas Andi (0811223344)',
            ])
            ->assertRedirect();

        $waKirim = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'notif_pengantaran')
            ->firstOrFail();
        $this->assertStringContainsString('SEDANG DIANTAR KURIR', $waKirim->isi_pesan);
        $this->assertStringContainsString('Jl. Kaliurang KM 7 No. 12', $waKirim->isi_pesan);
        $this->assertStringContainsString('Kurir Mas Andi', $waKirim->isi_pesan);

        // Halaman /admin/pesanan menampilkan tombol Lunasi Sisa dan tidak menampilkan Ready / Siap Diambil
        $this->actingAs($admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Sedang Diantar')
            ->assertDontSee('Ready / Siap Diambil (+WA)');

        // Pelunasan & Selesai -> WA selesai terkirim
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

        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'notif_selesai',
            'status_kirim' => 'terkirim',
        ]);
    }

    public function test_ambil_toko_branch_enforces_guard_sets_kasir_estimate_and_notifies_ready(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.client_key' => 'Mid-client-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'trx-qris-12345',
                'qr_string' => '00020101021226620014ID.CO.GOPAY.WWW',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-qris-12345/qr-code',
                    ],
                ],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/qris/trx-qris-12345/qr-code' => Http::response('PNG_BINARY_DATA', 200, [
                'Content-Type' => 'image/png',
            ]),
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
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-qris-12345/qr-code', $transaksi->qris_url);
        $this->assertSame('00020101021226620014ID.CO.GOPAY.WWW', $transaksi->qris_string);
        $this->assertSame('trx-qris-12345', $transaksi->midtrans_transaction_id);

        // Halaman lacak & QRIS merender komponen orderTracker serta tombol Cek Status Pembayaran
        $this->get(route('lacak.show', $transaksi->kode_tracking))
            ->assertOk()
            ->assertSee('Cek Status Pembayaran')
            ->assertSee('Batalkan Pembayaran');

        // Guard ketat: halaman /berhasil tidak boleh dibuka sebelum DP terverifikasi lunas
        $this->get(route('lacak.berhasil', $transaksi->kode_tracking))
            ->assertRedirect(route('lacak.show', $transaksi->kode_tracking));

        // Download QRIS PNG proxy bekerja saat menunggu_dp
        $this->get(route('lacak.qris-download', $transaksi->kode_tracking))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Signature salah ditolak 403
        $orderId = $transaksi->nomor_invoice;
        $statusCode = '200';
        $grossAmount = '40000.00';

        $this->postJson('/api/webhook/payment', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // Nominal tidak sesuai DP ditolak 422 (Anti-Tampering)
        $tamperedAmount = '100.00';
        $tamperedSig = hash('sha512', $orderId.$statusCode.$tamperedAmount.'SB-Mid-server-TESTKEY');
        $this->postJson('/api/webhook/payment', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $tamperedAmount,
            'signature_key' => $tamperedSig,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertStatus(422);

        // Signature SHA-512 & nominal valid -> diproses + dp_paid_at tercatat + WA struk_pembelian
        $validSig = hash('sha512', $orderId.$statusCode.$grossAmount.'SB-Mid-server-TESTKEY');
        $this->postJson('/api/webhook/payment', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSig,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'trx-qris-12345',
        ])->assertOk();

        $transaksi->refresh();
        $this->assertSame('diproses', $transaksi->status_pesanan);
        $this->assertSame('dp_lunas', $transaksi->status_pembayaran);
        $this->assertNotNull($transaksi->dp_paid_at);

        // Setelah DP lunas, halaman /berhasil bisa dibuka dan cek-status mengembalikan is_paid=true
        $this->getJson(route('lacak.cek-status', $transaksi->kode_tracking))
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache')
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('status_label', 'Sedang Dibuat')
            ->assertJsonPath('berhasil_url', route('lacak.berhasil', $transaksi->kode_tracking));

        $this->get(route('lacak.berhasil', $transaksi->kode_tracking))
            ->assertOk()
            ->assertSee('Pembayaran DP Berhasil!')
            ->assertSee($transaksi->nomor_invoice);

        // Strict Branching Guard: pesanan 'ambil_toko' TIDAK BOLEH masuk ke 'dikirim'
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'dikirim',
            ])
            ->assertSessionHasErrors('status_pesanan');

        // Halaman /admin/pesanan tidak menampilkan tombol Kirim Kurir pada pesanan ambil_toko
        $this->actingAs($admin)
            ->get(route('admin.pesanan.index'))
            ->assertOk()
            ->assertSee('Sedang Dibuat')
            ->assertDontSee('Kirim Kurir (+WA)');

        // Admin set estimasi ambil & klik Ready / Siap Diambil (+WA)
        $this->actingAs($admin)
            ->patch(route('admin.pesanan.update-status', $transaksi), [
                'status_pesanan' => 'siap_diambil',
                'waktu_ambil' => '2026-12-16 17:00',
            ])
            ->assertRedirect();

        $waReady = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'notif_siap_ambil')
            ->firstOrFail();
        $this->assertStringContainsString('READY / SIAP DIAMBIL', $waReady->isi_pesan);
        $this->assertStringContainsString('Rp 40.000', $waReady->isi_pesan);
    }

    public function test_cron_cancels_expired_orders_restores_reserved_stock_and_sends_wa_batal(): void
    {
        config(['services.whatsapp.mock' => true]);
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
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 5]],
        ])->assertCreated();

        $this->assertSame(0, $produk->fresh()->stok_harian);

        // Sebelum batas waktu 5 menit (4 menit kemudian), cron tidak membatalkan
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:04:00', 'Asia/Jakarta'));
        $this->artisan('tokoroti:cancel-expired-orders')
            ->expectsOutputToContain('Total dibatalkan: 0.')
            ->assertSuccessful();
        $this->assertSame('menunggu_dp', Transaksi::firstOrFail()->status_pesanan);

        // Setelah batas waktu 5 menit (6 menit kemudian), cron membatalkan & mengembalikan 2 stok + WA batal
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:06:00', 'Asia/Jakarta'));
        $this->artisan('tokoroti:cancel-expired-orders')
            ->expectsOutputToContain('Total dibatalkan: 1.')
            ->assertSuccessful();

        $transaksi = Transaksi::firstOrFail();
        $this->assertSame('batal', $transaksi->status_pesanan);
        $this->assertSame(2, $produk->fresh()->stok_harian);
        $this->assertDatabaseHas('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'notif_batal',
            'status_kirim' => 'terkirim',
        ]);
    }

    public function test_active_sync_polling_confirms_qris_payment_without_webhook(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-sync-999',
                'qr_string' => '000201010212SYNC',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-sync-999/qr-code',
                    ],
                ],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => '30000.00',
                'transaction_id' => 'trx-sync-999',
            ], 200),
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Brioche',
            'harga_jual' => 30000,
            'stok_harian' => 5,
            'is_tersedia' => true,
        ]);

        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Rina',
            'no_whatsapp' => '081299990000',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();

        $this->getJson(route('lacak.cek-status', $transaksi->kode_tracking))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('status_pembayaran', 'dp_lunas')
            ->assertJsonPath('berhasil_url', route('lacak.berhasil', $transaksi->kode_tracking));

        $transaksi->refresh();
        $this->assertSame('diproses', $transaksi->status_pesanan);
        $this->assertNotNull($transaksi->dp_paid_at);
        $this->assertSame('trx-sync-999', $transaksi->midtrans_transaction_id);
    }

    public function test_customer_cancel_payment_keeps_audit_record_cancels_midtrans_restores_stock_and_cart(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);
        Carbon::setTestNow(Carbon::parse('2026-12-16 11:00:00', 'Asia/Jakarta'));

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-cancel-111',
                'qr_string' => '000201010212CANCEL',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-cancel-111/qr-code',
                    ],
                ],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '201',
                'transaction_status' => 'pending',
                'gross_amount' => '30000.00',
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'cancel',
            ], 200),
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Pain au Chocolat',
            'harga_jual' => 30000,
            'stok_harian' => 10,
            'is_tersedia' => true,
        ]);

        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Sari',
            'no_whatsapp' => '081277778888',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'catatan' => 'Kirim pagi',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();
        // Durasi default 5 menit sinkron
        $this->assertSame(5, (int) $transaksi->created_at->diffInMinutes($transaksi->batas_bayar_dp));
        $this->assertSame(8, $produk->fresh()->stok_harian);

        $response = $this->post(route('lacak.batalkan', $transaksi->kode_tracking));

        $response->assertRedirect('/')
            ->assertSessionHas('info')
            ->assertSessionHas('restored_cart_items')
            ->assertSessionHas('restored_customer');

        // Record tetap tersimpan untuk audit trail, status batal & dibatalkan
        $transaksi->refresh();
        $this->assertSame('batal', $transaksi->status_pesanan);
        $this->assertSame('dibatalkan', $transaksi->status_pembayaran);
        $this->assertSame(10, $produk->fresh()->stok_harian);

        // Tidak ada spam WA notif_batal saat dibatalkan mandiri oleh pelanggan
        $this->assertDatabaseMissing('whatsapp_logs', [
            'transaksi_id' => $transaksi->id,
            'jenis_pesan' => 'notif_batal',
        ]);

        // Midtrans cancel dipanggil 1x
        Http::assertSent(fn ($req) => str_ends_with($req->url(), "/v2/{$transaksi->nomor_invoice}/cancel"));
    }

    public function test_customer_cancel_payment_redirects_to_berhasil_if_already_settled_in_midtrans(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-race-222',
                'qr_string' => '000201010212RACE',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-race-222/qr-code',
                    ],
                ],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => '15000.00',
                'transaction_id' => 'trx-race-222',
            ], 200),
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Bagel',
            'harga_jual' => 15000,
            'stok_harian' => 4,
            'is_tersedia' => true,
        ]);

        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Tono',
            'no_whatsapp' => '081266665555',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();

        $this->post(route('lacak.batalkan', $transaksi->kode_tracking))
            ->assertRedirect(route('lacak.berhasil', $transaksi->kode_tracking));

        $transaksi->refresh();
        $this->assertSame('diproses', $transaksi->status_pesanan);
        $this->assertSame('dp_lunas', $transaksi->status_pembayaran);
        $this->assertSame(2, $produk->fresh()->stok_harian);
    }

    public function test_force_cek_status_bypasses_auto_lock_and_updates_store_profile_in_wa(): void
    {
        config([
            'services.whatsapp.mock' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-TESTKEY',
            'services.midtrans.is_production' => false,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        // Admin perbarui profil toko lewat /admin/produksi/pengaturan
        $this->actingAs($admin)
            ->put(route('admin.produksi.pengaturan'), [
                'estimasi_buat_default_jam' => 5,
                'jam_buka_toko' => '08:00',
                'jam_tutup_toko' => '20:00',
                'nama_toko' => 'Bakery MSA Utama',
                'alamat_toko' => 'Jl. Malioboro No. 10, Yogyakarta',
                'kontak_toko' => '0811-2233-4455',
                'link_maps_toko' => 'https://maps.google.com/?q=Malioboro',
            ])
            ->assertRedirect(route('admin.produksi.index'));

        Http::fakeSequence()
            ->push([
                'status_code' => '201',
                'transaction_id' => 'trx-force-333',
                'qr_string' => '000201010212FORCE',
                'actions' => [[
                    'name' => 'generate-qr-code',
                    'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-force-333/qr-code',
                ]],
            ], 200)
            ->push([
                'status_code' => '200',
                'transaction_status' => 'pending',
                'gross_amount' => '20000.00',
            ], 200)
            ->push([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'gross_amount' => '20000.00',
                'transaction_id' => 'trx-force-333',
            ], 200);

        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Focaccia',
            'harga_jual' => 20000,
            'stok_harian' => 3,
            'is_tersedia' => true,
        ]);

        $this->postJson(route('publik.checkout.store'), [
            'nama' => 'Bima',
            'no_whatsapp' => '081255554444',
            'metode_pengiriman' => 'ambil_toko',
            'metode_pembayaran' => 'qris',
            'items' => [['produk_roti_id' => $produk->id, 'jumlah' => 2]],
        ])->assertCreated();

        $transaksi = Transaksi::firstOrFail();

        // Auto poll (force=0) mengunci midtrans_auto_lock selama 5 detik (status masih pending)
        $this->getJson(route('lacak.cek-status', $transaksi->kode_tracking))
            ->assertOk()
            ->assertJsonPath('is_paid', false);

        // Klik tombol manual (?force=1) langsung menembus auto_lock & memakai midtrans_force_lock
        $this->getJson(route('lacak.cek-status', ['kode_tracking' => $transaksi->kode_tracking, 'force' => 1]))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('status_pembayaran', 'dp_lunas')
            ->assertJsonPath('midtrans_status', 'settlement')
            ->assertJsonPath('redirect_url', route('lacak.berhasil', $transaksi->kode_tracking))
            ->assertJsonPath('berhasil_url', route('lacak.berhasil', $transaksi->kode_tracking))
            ->assertJsonPath('feedback_message', 'Pembayaran berhasil terverifikasi!');

        // WA struk_pembelian memuat profil toko terbaru & rincian item
        $waLunas = WhatsappLog::where('transaksi_id', $transaksi->id)
            ->where('jenis_pesan', 'struk_pembelian')
            ->firstOrFail();
        $this->assertStringContainsString('Bakery MSA Utama', $waLunas->isi_pesan);
        $this->assertStringContainsString('Jl. Malioboro No. 10, Yogyakarta', $waLunas->isi_pesan);
        $this->assertStringContainsString('0811-2233-4455', $waLunas->isi_pesan);
        $this->assertStringContainsString('Focaccia', $waLunas->isi_pesan);
    }
}
