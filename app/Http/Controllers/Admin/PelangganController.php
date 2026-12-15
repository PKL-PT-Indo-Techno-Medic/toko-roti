<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $pelanggans = Pelanggan::when($search !== '', function ($q) use ($search) {
            $term = '%'.mb_strtolower($search).'%';
            $q->whereRaw('LOWER(nama) LIKE ?', [$term])
                ->orWhereRaw('LOWER(no_whatsapp) LIKE ?', [$term]);
        })->latest()->paginate(15)->withQueryString();

        $editItem = $request->filled('edit') ? Pelanggan::find($request->edit) : null;

        return view('admin.pelanggan.index', compact('pelanggans', 'editItem', 'search'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_whatsapp' => ['required', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
        ]);

        $data['no_whatsapp'] = WhatsAppService::normalizePhone($data['no_whatsapp']);
        Pelanggan::create($data);

        return redirect()->route('admin.pelanggan.index')->with('success', 'Data pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_whatsapp' => ['required', 'string', 'max:25'],
            'alamat' => ['nullable', 'string'],
        ]);

        $data['no_whatsapp'] = WhatsAppService::normalizePhone($data['no_whatsapp']);
        $pelanggan->update($data);

        return redirect()->route('admin.pelanggan.index')->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan)
    {
        $pelanggan->delete();

        return redirect()->route('admin.pelanggan.index')->with('success', 'Data pelanggan berhasil dihapus.');
    }
}
