<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard operasional harian untuk Kasir.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        $validStatuses = Transaksi::STATUS_OMZET_SAH;

        $pesananDiproses = Transaksi::query()
            ->whereIn('status_pesanan', ['masuk_antrean', 'diproses'])
            ->count();

        $pesananSiapDiambil = Transaksi::query()
            ->whereIn('status_pesanan', ['siap_diambil', 'dikirim'])
            ->count();

        $selesaiHariIni = Transaksi::query()
            ->whereDate('created_at', $today)
            ->where('status_pesanan', 'selesai')
            ->count();

        $omzetHariIni = (float) Transaksi::query()
            ->whereDate('created_at', $today)
            ->whereIn('status_pesanan', $validStatuses)
            ->sum('total_harga');

        $antreanPesanan = Transaksi::query()
            ->with(['pelanggan', 'detailTransaksis.produkRoti'])
            ->whereIn('status_pesanan', ['masuk_antrean', 'diproses', 'siap_diambil', 'dikirim'])
            ->orderBy('created_at')
            ->limit(12)
            ->get();

        $stokProduk = ProdukRoti::query()
            ->with('kategori')
            ->orderBy('stok_harian')
            ->limit(10)
            ->get();

        return view('kasir.dashboard', [
            'stats' => [
                'diproses' => $pesananDiproses,
                'siap_diambil' => $pesananSiapDiambil,
                'selesai_hari_ini' => $selesaiHariIni,
                'omzet_hari_ini' => $omzetHariIni,
            ],
            'antreanPesanan' => $antreanPesanan,
            'stokProduk' => $stokProduk,
        ]);
    }
}
