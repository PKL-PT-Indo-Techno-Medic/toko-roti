<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdukRotiRequest;
use App\Models\Kategori;
use App\Models\ProdukRoti;
use App\Services\ProductImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProdukRotiController extends Controller
{
    public function index(Request $request)
    {
        $produks = ProdukRoti::with('kategori')->latest()->get();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $editItem = $request->filled('edit') ? ProdukRoti::find($request->edit) : null;

        return view('admin.produk.index', compact('produks', 'kategoris', 'editItem'));
    }

    public function store(ProdukRotiRequest $request, ProductImageService $imageService)
    {
        $data = $request->safe()->except('gambar');
        $data['deskripsi_singkat'] = filled($data['deskripsi_singkat'] ?? null) ? trim($data['deskripsi_singkat']) : null;
        $data['deskripsi_lengkap'] = filled($data['deskripsi_lengkap'] ?? null) ? trim($data['deskripsi_lengkap']) : null;

        $produk = ProdukRoti::create($data);

        if ($request->hasFile('gambar')) {
            $imageService->saveOrReplace($produk, $request->file('gambar'));
        }

        Cache::forget('katalog_publik_v1');
        Cache::forget('seo_sitemap_xml');

        return redirect()->route('admin.produk.index')->with('success', 'Produk roti berhasil ditambahkan.');
    }

    public function update(ProdukRotiRequest $request, ProdukRoti $produk, ProductImageService $imageService)
    {
        $data = $request->safe()->except('gambar');
        $data['deskripsi_singkat'] = filled($data['deskripsi_singkat'] ?? null) ? trim($data['deskripsi_singkat']) : null;
        $data['deskripsi_lengkap'] = filled($data['deskripsi_lengkap'] ?? null) ? trim($data['deskripsi_lengkap']) : null;

        $produk->update($data);

        if ($request->hasFile('gambar')) {
            $imageService->saveOrReplace($produk, $request->file('gambar'));
        }

        Cache::forget('katalog_publik_v1');
        Cache::forget('seo_sitemap_xml');

        return redirect()->route('admin.produk.index')->with('success', 'Produk roti berhasil diperbarui.');
    }

    public function destroy(ProdukRoti $produk)
    {
        $produk->delete(); // Soft delete (REQ-2.4)

        Cache::forget('katalog_publik_v1');
        Cache::forget('seo_sitemap_xml');

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil dihapus (soft delete).');
    }

    public function updateGambar(Request $request, ProdukRoti $produk, ProductImageService $imageService)
    {
        $request->validate([
            'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'gambar.required' => 'Pilih file foto roti terlebih dahulu.',
            'gambar.image'    => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'gambar.max'      => 'Ukuran gambar maksimal 5 MB.',
        ]);

        $imageService->saveOrReplace($produk, $request->file('gambar'));

        Cache::forget('katalog_publik_v1');
        Cache::forget('seo_sitemap_xml');

        return back()->with('success', "Gambar untuk {$produk->nama_produk} berhasil diunggah & dioptimalkan.");
    }

    public function destroyGambar(ProdukRoti $produk, ProductImageService $imageService)
    {
        $imageService->delete($produk);

        Cache::forget('katalog_publik_v1');
        Cache::forget('seo_sitemap_xml');

        return back()->with('success', "Gambar kustom {$produk->nama_produk} berhasil dihapus.");
    }
}
