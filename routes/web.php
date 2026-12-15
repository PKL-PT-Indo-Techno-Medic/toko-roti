<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicOrderController::class, 'index'])->name('home');
Route::get('/pesanan/katalog', [PublicOrderController::class, 'catalog'])->name('public.catalog');
Route::post('/pesanan/checkout', [PublicOrderController::class, 'checkout'])->name('public.checkout');
Route::get('/pesanan/status', [PublicOrderController::class, 'status'])->name('public.order.status');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
