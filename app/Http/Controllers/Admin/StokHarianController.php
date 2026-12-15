<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProdukRoti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokHarianController extends Controller
{
    public function index()
    {
        $produks = ProdukRoti::with('kategori')->orderBy('nama_produk')->get();

        return view('admin.stok.index', compact('produks'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'stok' => ['required', 'array'],
            'stok.*' => ['required', 'integer', 'min:0'],
        ], ['stok.*.min' => 'Nilai stok tidak boleh kurang dari 0.']);

        DB::transaction(function () use ($validated) {
            foreach ($validated['stok'] as $id => $nilai) {
                ProdukRoti::where('id', $id)->update(['stok_harian' => (int) $nilai]);
            }
        });

        return redirect()->route('admin.stok.index')->with('success', 'Seluruh stok harian berhasil diperbarui.');
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'kuota_reset' => ['required', 'integer', 'min:0'],
        ]);

        ProdukRoti::query()->update(['stok_harian' => (int) $validated['kuota_reset']]);

        return redirect()->route('admin.stok.index')
            ->with('success', "Stok seluruh produk berhasil direset menjadi {$validated['kuota_reset']}.");
    }
}
