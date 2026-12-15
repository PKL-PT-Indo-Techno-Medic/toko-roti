<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdukRotiRequest;
use App\Models\Kategori;
use App\Models\ProdukRoti;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ProdukRotiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $kategoriId = $request->query('kategori_id');

        $produks = ProdukRoti::query()
            ->with('kategori')
            ->when($search !== '', fn ($q) => $q->whereRaw('LOWER(nama_produk) LIKE ?', ['%'.mb_strtolower($search).'%']))
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $kategoris = Kategori::query()->orderBy('nama_kategori')->get();

        return view('admin.produk.index', [
            'produks' => $produks,
            'kategoris' => $kategoris,
            'search' => $search,
            'kategoriId' => $kategoriId,
        ]);
    }

    public function create(): View
    {
        $kategoris = Kategori::query()->orderBy('nama_kategori')->get();

        return view('admin.produk.create', [
            'kategoris' => $kategoris,
        ]);
    }

    public function store(ProdukRotiRequest $request): RedirectResponse
    {
        $data = $this->extractPayload($request);
        $produk = ProdukRoti::create($data);

        if ($request->hasFile('gambar_file')) {
            $produk->update([
                'gambar' => $this->storeProductImage($produk, $request->file('gambar_file')),
            ]);
        }

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk roti berhasil ditambahkan.');
    }

    public function edit(ProdukRoti $produk): View
    {
        $kategoris = Kategori::query()->orderBy('nama_kategori')->get();

        return view('admin.produk.edit', [
            'produk' => $produk,
            'kategoris' => $kategoris,
        ]);
    }

    public function update(ProdukRotiRequest $request, ProdukRoti $produk): RedirectResponse
    {
        $data = $this->extractPayload($request);

        if ($request->hasFile('gambar_file')) {
            $data['gambar'] = $this->storeProductImage($produk, $request->file('gambar_file'));
        }

        $produk->update($data);

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk roti berhasil diperbarui.');
    }

    public function destroy(ProdukRoti $produk): RedirectResponse
    {
        $produk->delete();

        return redirect()
            ->route('admin.produk.index')
            ->with('status', 'Produk roti berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(ProdukRotiRequest $request): array
    {
        $validated = $request->validated();

        return [
            'kategori_id' => (int) $validated['kategori_id'],
            'nama_produk' => trim($validated['nama_produk']),
            'deskripsi_singkat' => isset($validated['deskripsi_singkat']) ? trim((string) $validated['deskripsi_singkat']) : null,
            'deskripsi_lengkap' => isset($validated['deskripsi_lengkap']) ? trim((string) $validated['deskripsi_lengkap']) : null,
            'harga_jual' => $validated['harga_jual'],
            'stok_harian' => (int) $validated['stok_harian'],
            'is_tersedia' => $request->boolean('is_tersedia'),
            'is_featured' => $request->boolean('is_featured'),
        ];
    }

    private function storeProductImage(ProdukRoti $produk, UploadedFile $file): string
    {
        $dir = public_path('images/produk');
        File::ensureDirectoryExists($dir);

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $oldPath = "{$dir}/{$produk->id}.{$ext}";
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $filename = "{$produk->id}.{$ext}";
        $file->move($dir, $filename);

        return "/images/produk/{$filename}";
    }
}
