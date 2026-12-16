<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\OrderStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function index(Request $request)
    {
        $statusAktif = (string) $request->query('status', '');
        $search = trim((string) $request->query('search', ''));
        $tipe = (string) $request->query('tipe_pesanan', '');

        $countsRaw = Transaksi::selectRaw('status_pesanan, COUNT(*) as total')
            ->groupBy('status_pesanan')
            ->pluck('total', 'status_pesanan');

        $statusCounts = [
            'semua'        => $countsRaw->sum(),
            'menunggu_dp'  => (int) ($countsRaw['menunggu_dp'] ?? 0),
            'diproses'     => (int) ($countsRaw['diproses'] ?? 0),
            'siap_diambil' => (int) ($countsRaw['siap_diambil'] ?? 0),
            'selesai'      => (int) ($countsRaw['selesai'] ?? 0),
            'batal'        => (int) ($countsRaw['batal'] ?? 0),
        ];

        $pesanans = Transaksi::with(['pelanggan', 'user', 'detailTransaksis.produkRoti', 'whatsappLogs'])
            ->when($statusAktif !== '', fn (Builder $q) => $q->where('status_pesanan', $statusAktif))
            ->when($tipe !== '', fn (Builder $q) => $q->where('tipe_pesanan', $tipe))
            ->when($search !== '', function (Builder $q) use ($search) {
                $term = '%'.mb_strtolower($search).'%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->whereRaw('LOWER(nomor_invoice) LIKE ?', [$term])
                        ->orWhereHas('pelanggan', function (Builder $p) use ($term) {
                            $p->whereRaw('LOWER(nama) LIKE ?', [$term])
                              ->orWhereRaw('LOWER(no_whatsapp) LIKE ?', [$term]);
                        });
                });
            })
            ->orderByRaw("CASE
                WHEN status_pesanan = 'diproses' THEN 1
                WHEN status_pesanan = 'siap_diambil' THEN 2
                WHEN status_pesanan = 'menunggu_dp' THEN 3
                WHEN status_pesanan = 'selesai' THEN 4
                ELSE 5 END")
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.pesanan.index', compact(
            'pesanans',
            'statusCounts',
            'statusAktif',
            'search',
            'tipe'
        ));
    }

    public function updateStatus(
        Request $request,
        Transaksi $transaksi,
        OrderStatusService $orderStatusService
    ) {
        $validated = $request->validate([
            'status_pesanan' => ['required', 'in:diproses,siap_diambil,selesai,batal'],
        ], [
            'status_pesanan.in' => 'Nilai status pesanan tidak valid.',
        ]);

        $orderStatusService->updateStatus(
            $transaksi,
            $validated['status_pesanan'],
            $request->user(),
            'admin'
        );

        return back()->with(
            'success',
            "Status pesanan {$transaksi->nomor_invoice} berhasil diubah menjadi '{$validated['status_pesanan']}'."
        );
    }

    public function verifikasiDp(
        Request $request,
        Transaksi $transaksi,
        OrderStatusService $orderStatusService
    ) {
        $orderStatusService->confirmDpPaid($transaksi, $request->user(), 'admin_manual_verifikasi');

        return back()->with(
            'success',
            "DP untuk pesanan {$transaksi->nomor_invoice} telah diverifikasi LUNAS. Pesanan masuk tahap diproses."
        );
    }

    public function pelunasan(
        Request $request,
        Transaksi $transaksi,
        OrderStatusService $orderStatusService
    ) {
        $validated = $request->validate([
            'nominal_pelunasan' => ['required', 'numeric', 'min:0'],
            'metode_pelunasan' => ['required', 'in:tunai,qris,transfer'],
        ]);

        $trx = $orderStatusService->lunasiDanSelesaikan(
            $transaksi,
            (float) $validated['nominal_pelunasan'],
            $validated['metode_pelunasan'],
            $request->user(),
            $request->user()->role
        );

        $infoKembalian = (float) $trx->kembalian > 0
            ? ' Kembalian: Rp '.number_format((float) $trx->kembalian, 0, ',', '.').'.'
            : '';

        return back()->with('success', "Pelunasan {$trx->nomor_invoice} berhasil & pesanan selesai.{$infoKembalian}");
    }
}
