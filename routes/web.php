<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KasirController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\ProdukRotiController;
use App\Http\Controllers\Admin\ProduksiController;
use App\Http\Controllers\Admin\StokHarianController;
use App\Http\Controllers\Api\WebhookWhatsAppController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\MediaProdukController;
use App\Http\Controllers\Operasional\PosController;
use App\Http\Controllers\Operasional\TransaksiController as OperasionalTransaksiController;
use App\Http\Controllers\Operasional\WhatsappLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOrderController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\SitemapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicOrderController::class, 'index'])->name('home');
Route::get('/pesanan/katalog', [PublicOrderController::class, 'catalog'])->name('public.catalog');
Route::post('/pesanan/checkout', [PublicOrderController::class, 'checkout'])->name('public.checkout');
Route::get('/pesanan/status', [PublicOrderController::class, 'status'])->name('public.order.status');
Route::post('/checkout/dp', [PublicOrderController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('publik.checkout.store');
Route::get('/lacak/{kode_tracking}', [PublicOrderController::class, 'track'])
    ->name('lacak.show');
Route::get('/lacak/{kode_tracking}/cek-status', [PublicOrderController::class, 'cekStatus'])
    ->middleware('throttle:60,1')
    ->name('lacak.cek-status');
Route::get('/lacak/{kode_tracking}/qris-image', [PublicOrderController::class, 'downloadQris'])
    ->name('lacak.qris-download');
Route::get('/lacak/{kode_tracking}/berhasil', [PublicOrderController::class, 'berhasil'])
    ->name('lacak.berhasil');
Route::post('/lacak/{kode_tracking}/bukti-dp', [PublicOrderController::class, 'uploadBuktiDp'])
    ->middleware('throttle:10,1')
    ->name('lacak.upload-dp');
Route::post('/lacak/{kode_tracking}/batalkan', [PublicOrderController::class, 'batalkanPembayaran'])
    ->middleware('throttle:10,1')
    ->name('lacak.batalkan');
Route::post('/webhook/whatsapp', [WebhookWhatsAppController::class, 'receive']);
Route::get('/media/produk/{produk}', [MediaProdukController::class, 'show'])
    ->name('media.produk');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');


Route::middleware(['auth', 'active', 'nocache'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        return $request->user()?->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('kasir.dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'active', 'nocache', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // F.3 Kategori
        Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index');
        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{kategori}', [KategoriController::class, 'update'])->name('kategori.update');
        Route::delete('/kategori/{kategori}', [KategoriController::class, 'destroy'])->name('kategori.destroy');

        // F.4 Produk Roti
        Route::get('/produk', [ProdukRotiController::class, 'index'])->name('produk.index');
        Route::post('/produk', [ProdukRotiController::class, 'store'])->name('produk.store');
        Route::put('/produk/{produk}', [ProdukRotiController::class, 'update'])->name('produk.update');
        Route::delete('/produk/{produk}', [ProdukRotiController::class, 'destroy'])->name('produk.destroy');
        Route::post('/produk/{produk}/gambar', [ProdukRotiController::class, 'updateGambar'])->name('produk.gambar.update');
        Route::delete('/produk/{produk}/gambar', [ProdukRotiController::class, 'destroyGambar'])->name('produk.gambar.destroy');

        // F.5 Stok Harian
        Route::get('/stok', [StokHarianController::class, 'index'])->name('stok.index');
        Route::put('/stok', [StokHarianController::class, 'update'])->name('stok.update');
        Route::post('/stok/reset', [StokHarianController::class, 'reset'])->name('stok.reset');

        // Manajemen Pembuatan Roti & Antrean Dapur
        Route::get('/produksi', [ProduksiController::class, 'index'])->name('produksi.index');
        Route::put('/produksi/pengaturan', [ProduksiController::class, 'updatePengaturan'])->name('produksi.pengaturan');
        Route::put('/produksi/produk', [ProduksiController::class, 'updateProduk'])->name('produksi.produk');

        // F.6 Pelanggan
        Route::get('/pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');
        Route::post('/pelanggan', [PelangganController::class, 'store'])->name('pelanggan.store');
        Route::put('/pelanggan/{pelanggan}', [PelangganController::class, 'update'])->name('pelanggan.update');
        Route::delete('/pelanggan/{pelanggan}', [PelangganController::class, 'destroy'])->name('pelanggan.destroy');

        // F.7 Akun Kasir
        Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::post('/kasir', [KasirController::class, 'store'])->name('kasir.store');
        Route::put('/kasir/{kasir}', [KasirController::class, 'update'])->name('kasir.update');
        Route::patch('/kasir/{kasir}/toggle', [KasirController::class, 'toggle'])->name('kasir.toggle');

        // F.9 Laporan, Ekspor & WhatsApp
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');
        Route::get('/laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
        Route::post('/laporan/rekap-wa', [LaporanController::class, 'kirimRekapHarian'])->name('laporan.rekap-wa');
        Route::get('/laporan/{transaksi}', [LaporanController::class, 'show'])->name('laporan.show');
        Route::post('/whatsapp-logs/{log}/retry', [LaporanController::class, 'retryWhatsapp'])->name('whatsapp.retry');

        // F.8 Manajemen Pesanan
        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::patch('/pesanan/{transaksi}/status', [PesananController::class, 'updateStatus'])->name('pesanan.update-status');
        Route::patch('/pesanan/{transaksi}/verifikasi-dp', [PesananController::class, 'verifikasiDp'])->name('pesanan.verifikasi-dp');
        Route::patch('/pesanan/{transaksi}/pelunasan', [PesananController::class, 'pelunasan'])->name('pesanan.pelunasan');
    });

Route::middleware(['auth', 'active', 'nocache', 'role:kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'active', 'nocache', 'role:kasir,admin'])->group(function () {
    Route::patch('/pesanan/{transaksi}/pelunasan', [PesananController::class, 'pelunasan'])->name('kasir.pesanan.pelunasan');
});

Route::middleware(['auth', 'active', 'nocache', 'role:kasir'])
    ->prefix('operasional')
    ->name('operasional.')
    ->group(function () {
        Route::get('/pos', [PosController::class, 'create'])->name('pos.create');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    });

Route::middleware(['auth', 'active', 'nocache', 'role:admin,kasir'])
    ->prefix('operasional')
    ->name('operasional.')
    ->group(function () {
        Route::get('/transaksi', [OperasionalTransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [OperasionalTransaksiController::class, 'show'])->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/pdf', [OperasionalTransaksiController::class, 'pdf'])->name('transaksi.pdf');
        Route::patch('/transaksi/{transaksi}/status', [OperasionalTransaksiController::class, 'updateStatus'])->name('transaksi.update-status');

        Route::get('/whatsapp-logs', [WhatsappLogController::class, 'index'])->name('whatsapp-logs.index');
        Route::post('/whatsapp-logs/{whatsappLog}/retry', [WhatsappLogController::class, 'retry'])->name('whatsapp-logs.retry');
        Route::post('/whatsapp-logs/retry-all-failed', [WhatsappLogController::class, 'retryAllFailed'])->name('whatsapp-logs.retry-all');
    });

Route::get('/cron/tick', function (Request $request) {
    $expected = (string) config('services.whatsapp.verify_token');
    $incoming = (string) $request->query('token', '');

    abort_unless($expected !== '' && hash_equals($expected, $incoming), 403, 'Token cron tidak valid.');

    Artisan::call('tokoroti:cancel-expired-orders');

    // Jalankan rekap harian otomatis tepat 1 kali setiap hari pada jam 21:00–21:59 WIB
    if (
        now()->format('H') === '21'
        && Cache::add('rekap_harian_sent_'.now()->toDateString(), true, now()->addHours(20))
    ) {
        Artisan::call('tokoroti:send-daily-recap');
    }

    return response()->json([
        'status' => 'ok',
        'time'   => now()->toDateTimeString(),
    ]);
});

require __DIR__.'/auth.php';
