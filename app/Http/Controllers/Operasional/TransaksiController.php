<?php

namespace App\Http\Controllers\Operasional;

use App\Services\OrderStatusService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operasional\UpdateStatusTransaksiRequest;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly TransaksiService $transaksiService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $tipe = $request->query('tipe');

        $transaksis = Transaksi::query()
            ->with(['pelanggan', 'user'])
            ->when($search !== '', function ($q) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($needle, $search) {
                    $sub->whereRaw('LOWER(nomor_invoice) LIKE ?', [$needle])
                        ->orWhereHas('pelanggan', function ($pq) use ($needle, $search) {
                            $pq->whereRaw('LOWER(nama) LIKE ?', [$needle])
                                ->orWhere('no_whatsapp', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, ['menunggu_dp', 'masuk_antrean', 'diproses', 'siap_diambil', 'dikirim', 'selesai', 'batal'], true), fn ($q) => $q->where('status_pesanan', $status))
            ->when(in_array($tipe, ['langsung', 'preorder', 'kurir'], true), fn ($q) => $q->where('tipe_pesanan', $tipe))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('operasional.transaksi.index', [
            'transaksis' => $transaksis,
            'search' => $search,
            'status' => $status,
            'tipe' => $tipe,
        ]);
    }

    public function show(Transaksi $transaksi): View
    {
        $transaksi->load([
            'pelanggan',
            'user',
            'detailTransaksis.produkRoti',
            'whatsappLogs' => fn ($q) => $q->latest('id'),
        ]);

        return view('operasional.transaksi.show', [
            'transaksi' => $transaksi,
        ]);
    }

    public function pdf(Request $request, Transaksi $transaksi): Response
    {
        $transaksi->load([
            'pelanggan',
            'user',
            'detailTransaksis.produkRoti',
        ]);

        $pdf = Pdf::loadView('operasional.transaksi.pdf', [
            'transaksi' => $transaksi,
        ])->setPaper('a5', 'portrait');

        $filename = "struk-{$transaksi->nomor_invoice}.pdf";

        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }

    public function updateStatus(Request $request, Transaksi $transaksi, OrderStatusService $orderStatusService)
    {
        $validated = $request->validate([
            'status_pesanan'   => ['required', 'in:masuk_antrean,diproses,siap_diambil,dikirim,selesai,batal'],
            'waktu_ambil'      => ['nullable', 'date'],
            'info_operasional' => ['nullable', 'string', 'max:255'],
        ]);

        $orderStatusService->updateStatus(
            $transaksi,
            $validated['status_pesanan'],
            $request->user(),
            'kasir', // Menandai bahwa aksi dilakukan dari panel Kasir/Operasional
            $validated['waktu_ambil'] ?? null,
            $validated['info_operasional'] ?? null
        );

        return back()->with('success', "Status pesanan {$transaksi->nomor_invoice} berhasil diperbarui.");
    }
}
