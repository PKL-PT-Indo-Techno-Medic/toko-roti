<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\PelangganController as AdminPelangganController;
use App\Http\Controllers\Admin\ProdukRotiController as AdminProdukRotiController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Operasional\PosController;
use App\Http\Controllers\Operasional\TransaksiController as OperasionalTransaksiController;
use App\Http\Controllers\Operasional\WhatsappLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicOrderController::class, 'index'])->name('home');
Route::get('/pesanan/katalog', [PublicOrderController::class, 'catalog'])->name('public.catalog');
Route::post('/pesanan/checkout', [PublicOrderController::class, 'checkout'])->name('public.checkout');
Route::get('/pesanan/status', [PublicOrderController::class, 'status'])->name('public.order.status');

Route::get('/dashboard', function (Request $request) {
    if ($request->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('kasir.dashboard');
})->middleware(['auth', 'active', 'verified'])->name('dashboard');

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('kategoris', AdminKategoriController::class)->except(['show']);
        Route::resource('produk', AdminProdukRotiController::class)->except(['show']);
        Route::resource('users', AdminUserController::class)->except(['show']);
        Route::patch('users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])
            ->name('users.toggle-active');

        Route::resource('pelanggans', AdminPelangganController::class)
            ->only(['index', 'show', 'edit', 'update']);

        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-pdf', [AdminLaporanController::class, 'exportPdf'])->name('laporan.export-pdf');
        Route::get('/laporan/export-excel', [AdminLaporanController::class, 'exportExcel'])->name('laporan.export-excel');
    });

Route::middleware(['auth', 'active', 'role:kasir'])
    ->prefix('kasir')
    ->name('kasir.')
    ->group(function () {
        Route::get('/dashboard', [KasirDashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'active', 'role:admin,kasir'])
    ->prefix('operasional')
    ->name('operasional.')
    ->group(function () {
        Route::get('/pos', [PosController::class, 'create'])->name('pos.create');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');

        Route::get('/transaksi', [OperasionalTransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [OperasionalTransaksiController::class, 'show'])->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/pdf', [OperasionalTransaksiController::class, 'pdf'])->name('transaksi.pdf');
        Route::patch('/transaksi/{transaksi}/status', [OperasionalTransaksiController::class, 'updateStatus'])->name('transaksi.update-status');

        Route::get('/whatsapp-logs', [WhatsappLogController::class, 'index'])->name('whatsapp-logs.index');
        Route::post('/whatsapp-logs/{whatsappLog}/retry', [WhatsappLogController::class, 'retry'])->name('whatsapp-logs.retry');
        Route::post('/whatsapp-logs/retry-all-failed', [WhatsappLogController::class, 'retryAllFailed'])->name('whatsapp-logs.retry-all');
    });

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
