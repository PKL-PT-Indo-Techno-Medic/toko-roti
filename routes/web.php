<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KasirController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\ProdukRotiController;
use App\Http\Controllers\Admin\StokHarianController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $files = ['bakery.json', 'categories.json', 'product-assets.json', 'products.json'];
    $version = max(array_map(
        static fn (string $file): int => is_file($path = base_path('data/'.$file)) ? (int) filemtime($path) : 0,
        $files
    ));

    $landingData = Cache::remember("landing_page_data_{$version}", 3600, static function (): array {
        $readJson = static function (string $filename, array $fallback = []): array {
            $path = base_path('data/'.$filename);
            if (! is_file($path)) {
                return $fallback;
            }
            $decoded = json_decode((string) file_get_contents($path), true);

            return is_array($decoded) ? $decoded : $fallback;
        };

        $bakery = $readJson('bakery.json');
        $categories = array_values(array_filter(
            $readJson('categories.json'),
            static fn (array $cat): bool => empty($cat['deleted_at'])
        ));
        $productAssets = $readJson('product-assets.json');
        $products = array_values(array_map(
            static function (array $product) use ($productAssets): array {
                $idKey = (string) ($product['id'] ?? '');
                $asset = $productAssets[$idKey] ?? [];
                $product['image'] = $asset['image'] ?? '/assets/figma/product-sourdough-bread.png';
                $product['alt'] = $asset['alt'] ?? ($product['nama_produk'] ?? 'Produk Roti');

                return $product;
            },
            array_filter(
                $readJson('products.json'),
                static fn (array $product): bool => empty($product['deleted_at'])
            )
        ));

        return [
            'bakery' => $bakery,
            'categories' => $categories,
            'products' => $products,
        ];
    });

    return view('welcome', $landingData);
})->name('home');
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        return $request->user()?->role === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('kasir.dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::middleware(['auth', 'active', 'role:admin'])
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

        // F.5 Stok Harian
        Route::get('/stok', [StokHarianController::class, 'index'])->name('stok.index');
        Route::put('/stok', [StokHarianController::class, 'update'])->name('stok.update');
        Route::post('/stok/reset', [StokHarianController::class, 'reset'])->name('stok.reset');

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

        // Placeholder F.8 (akan diganti controller Manajemen Pesanan milik Orang 2 saat merge)
        Route::get('/pesanan', fn () => redirect()->route('admin.laporan.index'))->name('pesanan.index');
    });
Route::middleware(['auth', 'active', 'role:kasir,admin'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/dashboard', fn () => 'Halaman POS Kasir (Disiapkan untuk Orang 2)')->name('dashboard');
    });

require __DIR__.'/auth.php';
