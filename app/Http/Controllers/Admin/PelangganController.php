<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PelangganRequest;
use App\Models\Pelanggan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $pelanggans = Pelanggan::query()
            ->withCount('transaksis')
            ->withSum([
                'transaksis as total_belanja_sah' => fn ($q) => $q->whereIn('status_pesanan', ['diproses', 'siap_diambil', 'selesai']),
            ], 'total_harga')
            ->when($search !== '', function ($q) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($needle) {
                    $sub->whereRaw('LOWER(nama) LIKE ?', [$needle])
                        ->orWhere('no_whatsapp', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.pelanggans.index', [
            'pelanggans' => $pelanggans,
            'search' => $search,
        ]);
    }

    public function show(Pelanggan $pelanggan): View
    {
        $pelanggan->load([
            'transaksis' => fn ($q) => $q->with('detailTransaksis.produkRoti')->latest('id'),
        ]);

        return view('admin.pelanggans.show', [
            'pelanggan' => $pelanggan,
        ]);
    }

    public function edit(Pelanggan $pelanggan): View
    {
        return view('admin.pelanggans.edit', [
            'pelanggan' => $pelanggan,
        ]);
    }

    public function update(PelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $validated = $request->validated();

        $pelanggan->update([
            'nama' => trim($validated['nama']),
            'no_whatsapp' => $validated['no_whatsapp'],
            'alamat' => isset($validated['alamat']) ? trim((string) $validated['alamat']) : null,
        ]);

        return redirect()
            ->route('admin.pelanggans.show', $pelanggan)
            ->with('status', 'Data pelanggan berhasil diperbarui.');
    }
}
