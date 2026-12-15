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

class LaporanAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_cannot_access_admin_laporan_routes(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)->get('/admin/laporan')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/laporan/export-pdf')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/laporan/export-excel')->assertForbidden();
    }

    public function test_admin_laporan_calculates_valid_omzet_excluding_cancelled_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pelanggan = Pelanggan::create([
            'nama' => 'Sari',
            'no_whatsapp' => '6281234567890',
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-LAP-001',
            'user_id' => $admin->id,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'langsung',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'tunai',
            'total_item' => 2,
            'total_harga' => 75000,
            'nominal_bayar' => 100000,
            'kembalian' => 25000,
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-LAP-002',
            'user_id' => $admin->id,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'batal',
            'metode_pembayaran' => 'qris',
            'total_item' => 1,
            'total_harga' => 120000,
            'nominal_bayar' => 120000,
            'kembalian' => 0,
        ]);

        $today = now()->toDateString();

        $this->actingAs($admin)
            ->get("/admin/laporan?start_date={$today}&end_date={$today}")
            ->assertOk()
            ->assertSee('INV-LAP-001')
            ->assertSee('Rp 75.000')
            ->assertSee('Rp 120.000');
    }

    public function test_admin_can_export_laporan_pdf_and_excel(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pelanggan = Pelanggan::create([
            'nama' => 'Dedi',
            'no_whatsapp' => '6281234567895',
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-EXP-001',
            'user_id' => $admin->id,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'langsung',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'qris',
            'total_item' => 1,
            'total_harga' => 45000,
            'nominal_bayar' => 45000,
            'kembalian' => 0,
        ]);

        $today = now()->toDateString();

        $pdfResponse = $this->actingAs($admin)
            ->get("/admin/laporan/export-pdf?start_date={$today}&end_date={$today}");

        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $excelResponse = $this->actingAs($admin)
            ->get("/admin/laporan/export-excel?start_date={$today}&end_date={$today}");

        $excelResponse->assertOk();
        $disposition = (string) $excelResponse->headers->get('content-disposition');
        $this->assertStringContainsString("laporan-penjualan-{$today}-sd-{$today}.xlsx", $disposition);
    }

    public function test_kasir_and_admin_can_generate_transaction_invoice_pdf(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        $produk = ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Susu',
            'harga_jual' => 15000,
            'stok_harian' => 10,
            'is_tersedia' => true,
        ]);

        $transaksi = Transaksi::create([
            'nomor_invoice' => 'INV-PDF-001',
            'user_id' => $kasir->id,
            'pelanggan_id' => null,
            'tipe_pesanan' => 'langsung',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'tunai',
            'total_item' => 2,
            'total_harga' => 30000,
            'nominal_bayar' => 50000,
            'kembalian' => 20000,
        ]);

        DetailTransaksi::create([
            'transaksi_id' => $transaksi->id,
            'produk_roti_id' => $produk->id,
            'jumlah' => 2,
            'harga_satuan' => 15000,
            'subtotal' => 30000,
        ]);

        $response = $this->actingAs($kasir)
            ->get("/operasional/transaksi/{$transaksi->id}/pdf?download=1");

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_daily_sales_recap_command_dispatches_whatsapp_job_with_valid_omzet(): void
    {
        Queue::fake();

        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Cokelat',
            'harga_jual' => 12000,
            'stok_harian' => 8,
            'is_tersedia' => true,
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-RECAP-1',
            'user_id' => null,
            'pelanggan_id' => null,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'qris',
            'total_item' => 2,
            'total_harga' => 24000,
            'nominal_bayar' => 24000,
            'kembalian' => 0,
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-RECAP-2',
            'user_id' => null,
            'pelanggan_id' => null,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'batal',
            'metode_pembayaran' => 'qris',
            'total_item' => 5,
            'total_harga' => 90000,
            'nominal_bayar' => 90000,
            'kembalian' => 0,
        ]);

        $this->artisan('tokoroti:send-daily-recap')
            ->assertSuccessful();

        Queue::assertPushed(SendWhatsAppJob::class, function (SendWhatsAppJob $job) {
            return $job->jenisPesan === 'rekap_harian'
                && str_contains($job->isiPesan, 'Transaksi Sah: 1')
                && str_contains($job->isiPesan, 'Rp 24.000');
        });
    }
}
