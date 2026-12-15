<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanPenjualanExport;
use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    private const VALID_STATUSES = ['diproses', 'siap_diambil', 'selesai'];

    public function index(Request $request): View
    {
        $report = $this->buildReportData($request);

        return view('admin.laporan.index', $report);
    }

    public function exportPdf(Request $request): Response
    {
        $report = $this->buildReportData($request);

        $filename = "laporan-penjualan-{$report['startDate']}-sd-{$report['endDate']}.pdf";

        return Pdf::loadView('admin.laporan.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        $report = $this->buildReportData($request);

        $filename = "laporan-penjualan-{$report['startDate']}-sd-{$report['endDate']}.xlsx";

        return Excel::download(
            new LaporanPenjualanExport($report['transaksis']),
            $filename
        );
    }

    /**
     * Bangun data laporan penjualan terpusat (dipakai oleh halaman web, PDF, dan Excel).
     *
     * @return array<string, mixed>
     */
    private function buildReportData(Request $request): array
    {
        $startDate = $this->normalizeDate($request->query('start_date'), now()->startOfMonth()->toDateString());
        $endDate = $this->normalizeDate($request->query('end_date'), now()->toDateString());

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $status = (string) $request->query('status', '');
        $metode = (string) $request->query('metode', '');

        $startAt = Carbon::parse($startDate)->startOfDay();
        $endAt = Carbon::parse($endDate)->endOfDay();

        /** @var Collection<int, Transaksi> $transaksis */
        $transaksis = Transaksi::query()
            ->with(['pelanggan', 'user', 'detailTransaksis.produkRoti'])
            ->whereBetween('created_at', [$startAt, $endAt])
            ->when(in_array($status, ['diproses', 'siap_diambil', 'selesai', 'batal'], true), fn ($q) => $q->where('status_pesanan', $status))
            ->when(in_array($metode, ['tunai', 'qris', 'transfer'], true), fn ($q) => $q->where('metode_pembayaran', $metode))
            ->latest('id')
            ->get();

        $transaksiSah = $transaksis->whereIn('status_pesanan', self::VALID_STATUSES);
        $transaksiBatal = $transaksis->where('status_pesanan', 'batal');

        $summary = [
            'total_omzet_sah' => (float) $transaksiSah->sum('total_harga'),
            'jumlah_transaksi_sah' => $transaksiSah->count(),
            'total_item_terjual' => (int) $transaksiSah->sum('total_item'),
            'jumlah_batal' => $transaksiBatal->count(),
            'nominal_batal' => (float) $transaksiBatal->sum('total_harga'),
            'per_metode' => [
                'tunai' => (float) $transaksiSah->where('metode_pembayaran', 'tunai')->sum('total_harga'),
                'qris' => (float) $transaksiSah->where('metode_pembayaran', 'qris')->sum('total_harga'),
                'transfer' => (float) $transaksiSah->where('metode_pembayaran', 'transfer')->sum('total_harga'),
            ],
        ];

        return [
            'transaksis' => $transaksis,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'status' => $status,
            'metode' => $metode,
        ];
    }

    private function normalizeDate(mixed $input, string $fallback): string
    {
        if (! is_string($input) || trim($input) === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($input)->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
