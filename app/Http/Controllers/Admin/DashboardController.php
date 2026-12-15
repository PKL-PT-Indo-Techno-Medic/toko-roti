<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard ringkasan operasional untuk Admin / Owner.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        $validStatuses = ['diproses', 'siap_diambil', 'selesai'];

        $omzetHariIni = (float) Transaksi::query()
            ->whereDate('created_at', $today)
            ->whereIn('status_pesanan', $validStatuses)
            ->sum('total_harga');

        $transaksiHariIni = Transaksi::query()
            ->whereDate('created_at', $today)
            ->whereIn('status_pesanan', $validStatuses)
            ->count();

        $totalOmzetSah = (float) Transaksi::query()
            ->whereIn('status_pesanan', $validStatuses)
            ->sum('total_harga');

        $pesananAktif = Transaksi::query()
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil'])
            ->count();

        $transaksiBatal = Transaksi::query()
            ->where('status_pesanan', 'batal')
            ->count();

        $stokMenipis = ProdukRoti::query()
            ->with('kategori')
            ->where('stok_harian', '<=', 5)
            ->orderBy('stok_harian')
            ->get();

        $recentTransactions = Transaksi::query()
            ->with(['pelanggan', 'user'])
            ->latest('id')
            ->limit(8)
            ->get();

        $failedWhatsappCount = WhatsappLog::query()
            ->where('status_kirim', 'gagal')
            ->count();

        return view('admin.dashboard', [
            'stats' => [
                'omzet_hari_ini' => $omzetHariIni,
                'transaksi_hari_ini' => $transaksiHariIni,
                'total_omzet_sah' => $totalOmzetSah,
                'pesanan_aktif' => $pesananAktif,
                'transaksi_batal' => $transaksiBatal,
                'total_produk' => ProdukRoti::count(),
                'total_kategori' => Kategori::count(),
                'total_pelanggan' => Pelanggan::count(),
                'total_user_aktif' => User::where('is_active', true)->count(),
                'wa_gagal' => $failedWhatsappCount,
            ],
            'stokMenipis' => $stokMenipis,
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
