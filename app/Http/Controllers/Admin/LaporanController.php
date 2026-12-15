<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    private function buildFilteredQuery(Request $request): Builder
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal daripada tanggal awal.',
        ]);

        return Transaksi::with(['pelanggan', 'user'])
            ->when($request->filled('search'), function (Builder $q) use ($request) {
                $term = '%'.mb_strtolower(trim((string) $request->search)).'%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->whereRaw('LOWER(nomor_invoice) LIKE ?', [$term])
                        ->orWhereHas('pelanggan', fn (Builder $p) => $p->whereRaw('LOWER(nama) LIKE ?', [$term]));
                });
            })
            ->when($request->filled('start_date'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->start_date))
            ->when($request->filled('end_date'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->end_date))
            ->when($request->filled('status_pesanan'), fn (Builder $q) => $q->where('status_pesanan', $request->status_pesanan))
            ->when($request->filled('metode_pembayaran'), fn (Builder $q) => $q->where('metode_pembayaran', $request->metode_pembayaran))
            ->when($request->filled('tipe_pesanan'), fn (Builder $q) => $q->where('tipe_pesanan', $request->tipe_pesanan));
    }

    public function index(Request $request)
    {
        $query = $this->buildFilteredQuery($request);

        $jumlahTransaksi = (clone $query)->count();
        $omzetTercatat = (clone $query)
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil', 'selesai'])
            ->sum('total_harga');

        $transaksis = $query->latest()->paginate(15)->withQueryString();

        return view('admin.laporan.index', compact('transaksis', 'jumlahTransaksi', 'omzetTercatat'));
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['pelanggan', 'user', 'detailTransaksis.produkRoti', 'whatsappLogs']);

        return view('admin.laporan.show', compact('transaksi'));
    }

    public function retryWhatsapp(WhatsappLog $log)
    {
        if ($log->status_kirim !== 'gagal') {
            return back()->with('error', 'Hanya pesan berstatus gagal yang dapat dikirim ulang.');
        }

        $log->update(['status_kirim' => 'antrean']);

        SendWhatsAppJob::dispatch(
            $log->transaksi_id,
            $log->tujuan_nomor,
            $log->jenis_pesan,
            $log->isi_pesan,
            $log->id
        );

        return back()->with('success', 'Pesan WhatsApp berhasil dimasukkan kembali ke antrean.');
    }

    public function kirimRekapHarian()
    {
        Artisan::call('tokoroti:send-daily-recap');

        return back()->with('success', 'Rekap penjualan harian berhasil dijadwalkan ke WhatsApp Owner.');
    }

    private function buildExportPayload(Request $request): ?array
    {
        $transaksis = $this->buildFilteredQuery($request)->latest()->get();

        if ($transaksis->isEmpty()) {
            return null;
        }

        $validIds = $transaksis
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil', 'selesai'])
            ->pluck('id');

        $omzetTercatat = $transaksis
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil', 'selesai'])
            ->sum('total_harga');

        $itemTerjual = DetailTransaksi::with('produkRoti')
            ->whereIn('transaksi_id', $validIds)
            ->selectRaw('produk_roti_id, SUM(jumlah) as total_qty, SUM(subtotal) as total_nilai')
            ->groupBy('produk_roti_id')
            ->get();

        $sisaStok = ProdukRoti::orderBy('nama_produk')->get();

        return compact('transaksis', 'omzetTercatat', 'itemTerjual', 'sisaStok');
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildExportPayload($request);
        if (! $data) {
            return back()->with('error', 'Tidak ada data transaksi pada filter ini untuk diekspor.');
        }

        $pdf = Pdf::loadView('admin.laporan.export', $data)->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penjualan-'.now()->format('Ymd-His').'.pdf');
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildExportPayload($request);
        if (! $data) {
            return back()->with('error', 'Tidak ada data transaksi pada filter ini untuk diekspor.');
        }

        return Excel::download(
            new LaporanExport($data),
            'laporan-penjualan-'.now()->format('Ymd-His').'.xlsx'
        );
    }
}
