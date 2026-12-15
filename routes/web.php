<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $readJson = static function (string $filename, array $fallback = []): array {
        $path = base_path('data/' . $filename);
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

    return view('welcome', [
        'bakery' => $bakery,
        'categories' => $categories,
        'products' => $products,
    ]);
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
