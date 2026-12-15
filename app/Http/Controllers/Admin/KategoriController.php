<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $kategoris = Kategori::withCount('produkRotis')->latest()->get();
        $editItem = $request->filled('edit') ? Kategori::find($request->edit) : null;

        return view('admin.kategori.index', compact('kategoris', 'editItem'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('kategoris', 'nama_kategori')->whereNull('deleted_at'),
            ],
        ], ['nama_kategori.required' => 'Nama kategori wajib diisi.']);

        Kategori::create($data);

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori)
    {
        $data = $request->validate([
            'nama_kategori' => [
                'required', 'string', 'max:100',
                Rule::unique('kategoris', 'nama_kategori')->whereNull('deleted_at')->ignore($kategori->id),
            ],
        ]);

        $kategori->update($data);

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori)
    {
        $kategori->delete(); // Soft delete (REQ-2.5)

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil dihapus (soft delete).');
    }
}
