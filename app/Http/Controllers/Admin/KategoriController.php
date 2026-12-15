<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $kategoris = Kategori::query()
            ->withCount('produkRotis')
            ->when($search !== '', fn ($q) => $q->whereRaw('LOWER(nama_kategori) LIKE ?', ['%'.mb_strtolower($search).'%']))
            ->orderBy('nama_kategori')
            ->paginate(12)
            ->withQueryString();

        return view('admin.kategoris.index', [
            'kategoris' => $kategoris,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.kategoris.create');
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        Kategori::create($request->validated());

        return redirect()
            ->route('admin.kategoris.index')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('admin.kategoris.edit', [
            'kategori' => $kategori,
        ]);
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return redirect()
            ->route('admin.kategoris.index')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->produkRotis()->exists()) {
            return redirect()
                ->route('admin.kategoris.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh produk aktif.');
        }

        $kategori->delete();

        return redirect()
            ->route('admin.kategoris.index')
            ->with('status', 'Kategori berhasil dihapus.');
    }
}
