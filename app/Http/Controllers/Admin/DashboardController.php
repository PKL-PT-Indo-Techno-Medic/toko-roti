<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProdukRoti;
use App\Models\Transaksi;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $transaksiHariIniQuery = Transaksi::whereDate('created_at', $today)
            ->whereIn('status_pesanan', Transaksi::STATUS_OMZET_SAH);

        $jumlahTransaksiHariIni = (clone $transaksiHariIniQuery)->count();
        $itemTerjualHariIni = (clone $transaksiHariIniQuery)->sum('total_item');
        $totalStokTersedia = ProdukRoti::where('is_tersedia', true)->sum('stok_harian');
        $pesananPerluDiproses = Transaksi::whereIn('status_pesanan', ['masuk_antrean', 'diproses'])->count();
        $pesananSiapDiambil = Transaksi::whereIn('status_pesanan', ['siap_diambil', 'dikirim'])->count();

        $pesananTerbaru = Transaksi::with('pelanggan')
            ->latest()
            ->take(8)
            ->get();

        $ringkasanStok = ProdukRoti::with('kategori')
            ->orderBy('stok_harian', 'asc')
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'jumlahTransaksiHariIni',
            'itemTerjualHariIni',
            'totalStokTersedia',
            'pesananPerluDiproses',
            'pesananSiapDiambil',
            'pesananTerbaru',
            'ringkasanStok'
        ));
    }
}
