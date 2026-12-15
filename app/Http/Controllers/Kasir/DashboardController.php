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
        $validStatuses = ['diproses', 'siap_diambil', 'selesai'];

        $pesananDiproses = Transaksi::query()
            ->where('status_pesanan', 'diproses')
            ->count();

        $pesananSiapDiambil = Transaksi::query()
            ->where('status_pesanan', 'siap_diambil')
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
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil'])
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
