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
        $statusOptions = Transaksi::statusFilterOptions();
        $selectedStatus = (string) $request->query('status', $request->query('status_pesanan', ''));
        $search = trim((string) $request->query('q', ''));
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
            ->when($selectedStatus !== '' && array_key_exists($selectedStatus, $statusOptions), fn ($q) => $q->where('status_pesanan', $selectedStatus))
            ->when(in_array($tipe, ['langsung', 'preorder', 'kurir'], true), fn ($q) => $q->where('tipe_pesanan', $tipe))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('operasional.transaksi.index', [
            'transaksis' => $transaksis,
            'statusOptions' => $statusOptions,
            'selectedStatus' => $selectedStatus,
            'search' => $search,
            'status' => $selectedStatus,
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

    public function updateStatus(
        UpdateStatusTransaksiRequest $request,
        Transaksi $transaksi,
        OrderStatusService $orderStatusService
    ): RedirectResponse {
        $validated = $request->validated();

        try {
            $updated = $orderStatusService->updateStatus(
                $transaksi,
                $validated['status_pesanan'],
                $request->user(),
                $request->user()->role,
                $validated['waktu_ambil'] ?? null,
                $validated['info_operasional'] ?? null
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('operasional.transaksi.show', $transaksi)
                ->with('error', collect($e->errors())->flatten()->first() ?? 'Perubahan status tidak valid.');
        } catch (\Throwable $e) {
            error_log('Gagal updateStatus transaksi #'.$transaksi->id.': '.$e->getMessage());

            return redirect()
                ->route('operasional.transaksi.show', $transaksi)
                ->with('error', 'Terjadi kendala saat memperbarui status pesanan: '.$e->getMessage());
        }

        $message = match ($updated->status_pesanan) {
            'masuk_antrean' => "Status {$updated->nomor_invoice} masuk ke Antrean Dapur dan notifikasi WhatsApp dikirim.",
            'diproses'      => "Status {$updated->nomor_invoice} diubah menjadi Sedang Dibuat / Baking dan notifikasi WhatsApp dikirim.",
            'siap_diambil'  => "Status {$updated->nomor_invoice} diubah menjadi Siap Diambil dan notifikasi WhatsApp dikirim.",
            'dikirim'       => "Status {$updated->nomor_invoice} diubah menjadi Sedang Diantar dan notifikasi WhatsApp dikirim.",
            'selesai'       => "Pesanan {$updated->nomor_invoice} ditandai Selesai.",
            'batal'         => "Pesanan {$updated->nomor_invoice} dibatalkan dan stok harian produk berhasil dipulihkan.",
            default         => "Status pesanan {$updated->nomor_invoice} berhasil diperbarui.",
        };

        return redirect()
            ->route('operasional.transaksi.show', $updated)
            ->with('status', $message);
    }
}
