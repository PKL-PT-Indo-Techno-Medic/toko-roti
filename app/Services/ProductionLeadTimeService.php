<?php

namespace App\Services;

use App\Models\PengaturanToko;
use App\Models\ProdukRoti;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ProductionLeadTimeService
{
    public function analyzeCart(array $items, ?Carbon $waktuSekarang = null): array
    {
        $now = ($waktuSekarang ?? now())->copy();
        $defaultJam = PengaturanToko::defaultEstimasiJam();

        $rincian = [];
        $maxEstimasiJam = 0;
        $adaYangPerluDibuat = false;

        foreach ($items as $item) {
            $produk = ProdukRoti::findOrFail($item['produk_roti_id']);
            $qty = max(1, (int) $item['jumlah']);

            if (! $produk->is_tersedia) {
                throw ValidationException::withMessages([
                    'items' => "Produk {$produk->nama_produk} sedang tidak aktif/tidak dijual.",
                ]);
            }

            $dariStok = min($produk->stok_harian, $qty);
            $perluDibuat = max(0, $qty - $dariStok);

            if ($perluDibuat > 0) {
                if (! $produk->bisa_dibuat_po) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$produk->nama_produk} hanya tersisa {$produk->stok_harian} dan tidak menerima pembuatan PO.",
                    ]);
                }

                $adaYangPerluDibuat = true;
                $estimasiProduk = $produk->estimasi_jam_buat ?? $defaultJam;
                $maxEstimasiJam = max($maxEstimasiJam, $estimasiProduk);
            }

            $rincian[$produk->id] = [
                'produk'              => $produk,
                'jumlah'              => $qty,
                'jumlah_dari_stok'    => $dariStok,
                'jumlah_perlu_dibuat' => $perluDibuat,
                'estimasi_jam'        => $perluDibuat > 0 ? ($produk->estimasi_jam_buat ?? $defaultJam) : 0,
            ];
        }

        $waktuMinimal = $this->hitungWaktuAmbilMinimal($now, $maxEstimasiJam);

        return [
            'rincian'                => $rincian,
            'ada_yang_perlu_dibuat'  => $adaYangPerluDibuat,
            'max_estimasi_jam'       => $maxEstimasiJam,
            'waktu_ambil_minimal'    => $waktuMinimal,
            'min_datetime_local'     => $waktuMinimal->format('Y-m-d\TH:i'),
        ];
    }

    /**
     * Menghitung waktu ambil tercepat dengan mempertimbangkan jam operasional toko.
     */
    public function hitungWaktuAmbilMinimal(Carbon $mulai, int $estimasiJam): Carbon
    {
        $jamBuka = (string) PengaturanToko::getValue('jam_buka_toko', '07:00');
        $jamTutup = (string) PengaturanToko::getValue('jam_tutup_toko', '21:00');

        // Jika semua ready stock, cukup beri jeda penyiapan/pengemasan 15 menit
        $target = $estimasiJam > 0
            ? $mulai->copy()->addHours($estimasiJam)
            : $mulai->copy()->addMinutes(15);

        [$bukaJam, $bukaMenit] = array_map('intval', explode(':', $jamBuka));
        [$tutupJam, $tutupMenit] = array_map('intval', explode(':', $jamTutup));

        $bukaHariIni = $target->copy()->setTime($bukaJam, $bukaMenit, 0);
        $tutupHariIni = $target->copy()->setTime($tutupJam, $tutupMenit, 0);

        // Jika target melewati jam tutup, geser ke jam buka keesokan harinya
        if ($target->greaterThan($tutupHariIni)) {
            $target = $bukaHariIni->copy()->addDay();
        } elseif ($target->lessThan($bukaHariIni)) {
            // Jika pesan dini hari sebelum toko buka, geser ke jam buka + estimasi produksi
            $target = $bukaHariIni->copy()->addHours($estimasiJam);
        }

        return $target;
    }

    /**
     * Validasi server agar input waktu_ambil pelanggan tidak bisa diakali via Inspect Element.
     */
    public function validatePickupTime(Carbon $waktuAmbilDipilih, Carbon $waktuMinimal, int $maxEstimasiJam): void
    {
        if ($waktuAmbilDipilih->lessThan($waktuMinimal)) {
            $formatMin = $waktuMinimal->format('d M Y H:i');
            $alasan = $maxEstimasiJam > 0
                ? "Pesanan memerlukan waktu pembuatan minimal {$maxEstimasiJam} jam."
                : "Pesanan memerlukan waktu penyiapan minimal 15 menit.";

            throw ValidationException::withMessages([
                'waktu_ambil' => "{$alasan} Waktu pengambilan paling cepat adalah {$formatMin}.",
            ]);
        }
    }
}
