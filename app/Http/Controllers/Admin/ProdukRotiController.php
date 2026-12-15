<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdukRotiRequest;
use App\Models\Kategori;
use App\Models\ProdukRoti;
use Illuminate\Http\Request;

class ProdukRotiController extends Controller
{
    public function index(Request $request)
    {
        $produks = ProdukRoti::with('kategori')->latest()->get();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $editItem = $request->filled('edit') ? ProdukRoti::find($request->edit) : null;

        return view('admin.produk.index', compact('produks', 'kategoris', 'editItem'));
    }

    public function store(ProdukRotiRequest $request)
    {
        ProdukRoti::create($request->validated());

        return redirect()->route('admin.produk.index')->with('success', 'Produk roti berhasil ditambahkan.');
    }

    public function update(ProdukRotiRequest $request, ProdukRoti $produk)
    {
        $produk->update($request->validated());

        return redirect()->route('admin.produk.index')->with('success', 'Produk roti berhasil diperbarui.');
    }

    public function destroy(ProdukRoti $produk)
    {
        $produk->delete(); // Soft delete (REQ-2.4)

        return redirect()->route('admin.produk.index')->with('success', 'Produk berhasil dihapus (soft delete).');
    }
}
