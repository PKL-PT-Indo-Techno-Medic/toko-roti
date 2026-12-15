<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operasional\PosStoreRequest;
use App\Models\ProdukRoti;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private readonly TransaksiService $transaksiService,
    ) {}

    public function create(): View
    {
        $produks = ProdukRoti::query()
            ->with('kategori')
            ->where('is_tersedia', true)
            ->where('stok_harian', '>', 0)
            ->orderBy('nama_produk')
            ->get();

        return view('operasional.pos.create', [
            'produks' => $produks,
        ]);
    }

    public function store(PosStoreRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $statusAwal = $validated['tipe_pesanan'] === 'langsung' ? 'selesai' : 'diproses';

        $result = $this->transaksiService->createTransaction([
            'user_id' => $request->user()->id,
            'nama' => $validated['nama'] ?? null,
            'no_whatsapp' => $validated['no_whatsapp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'tipe_pesanan' => $validated['tipe_pesanan'],
            'status_pesanan' => $statusAwal,
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'waktu_ambil' => $validated['waktu_ambil'] ?? null,
            'nominal_bayar' => $validated['nominal_bayar'] ?? null,
            'items' => $validated['items'],
        ]);

        return redirect()
            ->route('operasional.transaksi.show', $result['transaksi'])
            ->with('status', "Transaksi POS {$result['transaksi']->nomor_invoice} berhasil dicatat.");
    }
}
