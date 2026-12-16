<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailTransaksi;
use App\Models\PengaturanToko;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProduksiController extends Controller
{
    public function index()
    {
        // 1. Pengaturan Global Toko (1 query via allCached)
        $allSettings = PengaturanToko::allCached();
        $estimasiDefault = PengaturanToko::defaultEstimasiJam();
        $jamBuka = (string) ($allSettings['jam_buka_toko'] ?? '07:00');
        $jamTutup = (string) ($allSettings['jam_tutup_toko'] ?? '21:00');
        $namaToko = (string) ($allSettings['nama_toko'] ?? 'Toko Roti Makmur Sejahtera Abadi');
        $alamatToko = (string) ($allSettings['alamat_toko'] ?? '');
        $kontakToko = (string) ($allSettings['kontak_toko'] ?? '');
        $linkMapsToko = (string) ($allSettings['link_maps_toko'] ?? '');

        // 2. Daftar Produk untuk atur estimasi khusus & izin PO
        $produks = ProdukRoti::with('kategori')->orderBy('nama_produk')->get();

        // 3. Rekap Total Roti yang WAJIB Dipanggang Dapur Saat Ini (status 'masuk_antrean' atau 'diproses')
        $rekapDapur = DetailTransaksi::with('produkRoti')
            ->where('jumlah_perlu_dibuat', '>', 0)
            ->whereHas('transaksi', fn ($q) => $q->whereIn('status_pesanan', ['masuk_antrean', 'diproses']))
            ->selectRaw('produk_roti_id, SUM(jumlah_perlu_dibuat) as total_panggang, COUNT(DISTINCT transaksi_id) as jumlah_pesanan')
            ->groupBy('produk_roti_id')
            ->get();

        // 4. Antrean Pesanan yang Mengandung Item Perlu Dibuat (urut deadline waktu_ambil terdekat)
        $antreanPesanan = Transaksi::with([
            'pelanggan',
            'detailTransaksis' => fn ($q) => $q->where('jumlah_perlu_dibuat', '>', 0)->with('produkRoti'),
        ])
            ->whereIn('status_pesanan', ['masuk_antrean', 'diproses'])
            ->whereHas('detailTransaksis', fn ($q) => $q->where('jumlah_perlu_dibuat', '>', 0))
            ->orderByRaw('CASE WHEN waktu_ambil IS NULL THEN 1 ELSE 0 END, waktu_ambil ASC')
            ->get();

        return view('admin.produksi.index', compact(
            'estimasiDefault',
            'jamBuka',
            'jamTutup',
            'namaToko',
            'alamatToko',
            'kontakToko',
            'linkMapsToko',
            'produks',
            'rekapDapur',
            'antreanPesanan'
        ));
    }

    public function updatePengaturan(Request $request)
    {
        $validated = $request->validate([
            'estimasi_buat_default_jam' => ['required', 'integer', 'min:1', 'max:168'],
            'jam_buka_toko' => ['required', 'date_format:H:i'],
            'jam_tutup_toko' => ['required', 'date_format:H:i', 'after:jam_buka_toko'],
            'nama_toko' => ['nullable', 'string', 'max:150'],
            'alamat_toko' => ['nullable', 'string', 'max:300'],
            'kontak_toko' => ['nullable', 'string', 'max:50'],
            'link_maps_toko' => ['nullable', 'url', 'max:300'],
        ], [
            'jam_tutup_toko.after' => 'Jam tutup harus lebih lambat daripada jam buka toko.',
        ]);

        PengaturanToko::setValue('estimasi_buat_default_jam', $validated['estimasi_buat_default_jam']);
        PengaturanToko::setValue('jam_buka_toko', $validated['jam_buka_toko']);
        PengaturanToko::setValue('jam_tutup_toko', $validated['jam_tutup_toko']);

        foreach (['nama_toko', 'alamat_toko', 'kontak_toko', 'link_maps_toko'] as $kunci) {
            if (array_key_exists($kunci, $validated) && $validated[$kunci] !== null && trim((string) $validated[$kunci]) !== '') {
                PengaturanToko::setValue($kunci, trim((string) $validated[$kunci]));
            }
        }

        return redirect()->route('admin.produksi.index')
            ->with('success', 'Pengaturan durasi pembuatan, jam operasional & profil toko berhasil disimpan.');
    }

    public function updateProduk(Request $request)
    {
        $validated = $request->validate([
            'produk'                     => ['required', 'array'],
            'produk.*.estimasi_jam_buat' => ['nullable', 'integer', 'min:1', 'max:168'],
            'produk.*.bisa_dibuat_po'    => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['produk'] as $id => $row) {
                $estimasi = $row['estimasi_jam_buat'] ?? null;
                ProdukRoti::where('id', $id)->update([
                    'estimasi_jam_buat' => ($estimasi !== null && $estimasi !== '') ? (int) $estimasi : null,
                    'bisa_dibuat_po'    => (bool) $row['bisa_dibuat_po'],
                ]);
            }
        });

        return redirect()->route('admin.produksi.index')
            ->with('success', 'Estimasi pembuatan & status PO seluruh produk berhasil diperbarui.');
    }
}
