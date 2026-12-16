<?php

namespace App\Services;

use App\Models\PengaturanToko;
use App\Models\Transaksi;
use App\Models\User;

class WhatsAppMessageFormatter
{
    private const DIVIDER_STRONG = '━━━━━━━━━━━━━━━━━━━━━━';
    private const DIVIDER_SOFT = '──────────────────────';

    private function rp(float|int|string $angka): string
    {
        return 'Rp '.number_format((float) $angka, 0, ',', '.');
    }

    private function storeProfile(): array
    {
        $all = PengaturanToko::allCached();

        return [
            'nama' => $all['nama_toko'] ?? 'Toko Roti Makmur Sejahtera Abadi',
            'alamat' => $all['alamat_toko'] ?? '-',
            'kontak' => $all['kontak_toko'] ?? '-',
            'maps' => $all['link_maps_toko'] ?? '',
            'jam_buka' => ($all['jam_buka_toko'] ?? '07:00').' – '.($all['jam_tutup_toko'] ?? '21:00').' WIB',
            'rekening' => $all['rekening_dp_manual'] ?? '-',
            'kasir' => $all['nama_kasir_default'] ?? 'Tim Kasir & Dapur MSA',
        ];
    }

    private function header(string $badgeJudul): string
    {
        $toko = $this->storeProfile();

        return "🥐 *{$toko['nama']}*\n"
            ."_{$badgeJudul}_\n"
            .self::DIVIDER_STRONG;
    }

    private function rincianItemBlock(Transaksi $trx): string
    {
        $trx->loadMissing(['detailTransaksis.produkRoti']);

        $lines = ["🧾 *RINCIAN PESANAN ({$trx->total_item} item)*"];
        foreach ($trx->detailTransaksis as $idx => $item) {
            $no = $idx + 1;
            $nama = $item->produkRoti->nama_produk ?? 'Produk Roti';
            $sub = $this->rp($item->subtotal);
            $tagFresh = $item->jumlah_perlu_dibuat > 0
                ? " _(Fresh Bake: {$item->jumlah_perlu_dibuat})_"
                : '';

            $lines[] = "{$no}. {$nama} × {$item->jumlah}{$tagFresh}\n    ↳ {$sub}";
        }

        if (! empty($trx->catatan)) {
            $lines[] = "📝 _Catatan:_ {$trx->catatan}";
        }

        return implode("\n", $lines);
    }

    private function ringkasanKeuanganBlock(Transaksi $trx, bool $dpSudahLunas = false): string
    {
        $total = $this->rp($trx->total_harga);
        $dp = $this->rp($trx->nominal_dp);
        $sisa = (float) $trx->sisa_tagihan;
        $metode = strtoupper((string) $trx->metode_pembayaran);

        $statusBayarTeks = match ($trx->status_pembayaran) {
            'lunas' => '✅ LUNAS',
            'dp_lunas' => '✅ DP LUNAS',
            'menunggu_verifikasi_dp' => '🔎 Menunggu Verifikasi Bukti',
            default => '⏳ Belum Bayar DP',
        };

        $lines = [
            '💳 *RINGKASAN PEMBAYARAN*',
            "• Total Pesanan  : {$total}",
            "• DP ({$metode})     : {$dp}".($dpSudahLunas ? ' ✅' : ''),
        ];

        if ($sisa > 0 && $trx->status_pembayaran !== 'lunas') {
            $lines[] = "• *Sisa Pelunasan : {$this->rp($sisa)}*";
        } else {
            $lines[] = '• Sisa Pelunasan : Rp 0';
        }

        $lines[] = "• Status Bayar   : *{$statusBayarTeks}*";

        return implode("\n", $lines);
    }

    private function infoKasirDanTokoBlock(Transaksi $trx, ?User $actor = null, bool $sertakanMaps = false): string
    {
        $toko = $this->storeProfile();
        $namaKasir = $actor?->name ?? $trx->user?->name ?? $toko['kasir'];

        $lines = [
            self::DIVIDER_SOFT,
            "👩‍🍳 *Kasir / PIC* : {$namaKasir}",
            "📍 *Alamat Toko* : {$toko['alamat']}",
            "🕒 *Jam Buka*    : {$toko['jam_buka']}",
            "📞 *Kontak Toko* : {$toko['kontak']}",
        ];

        if ($sertakanMaps && ! empty($toko['maps'])) {
            $lines[] = "🗺️ *Lokasi Maps* : {$toko['maps']}";
        }

        return implode("\n", $lines);
    }

    /**
     * WA #1: Tagihan DP saat pelanggan baru selesai Checkout Online.
     */
    public function tagihanDp(Transaksi $trx): string
    {
        $trx->loadMissing(['pelanggan', 'detailTransaksis.produkRoti']);
        $toko = $this->storeProfile();
        $nama = $trx->pelanggan->nama ?? 'Pelanggan';
        $linkLacak = route('lacak.show', $trx->kode_tracking);
        $batas = $trx->batas_bayar_dp?->format('d M Y, H:i').' WIB';
        $isDiantar = ($trx->metode_pengiriman ?? 'ambil_toko') === 'diantar';

        $infoPenerimaan = $isDiantar
            ? "🛵 *Penerimaan*  : Diantar Kurir\n🏠 *Tujuan*      : ".($trx->alamat_pengiriman ?? $trx->pelanggan->alamat ?? '-')
            : "🛍️ *Penerimaan*  : Ambil Sendiri di Toko\n⏱️ *Jadwal Siap* : _Akan dikonfirmasi kasir setelah DP lunas_";

        $instruksiBayar = $trx->metode_pembayaran === 'qris'
            ? "📲 *Cara Bayar QRIS:*\nBuka tautan di bawah untuk scan atau simpan gambar QRIS melalui DANA, GoPay, OVO, atau m-Banking."
            : "🏦 *Transfer Bank Resmi:*\n`{$toko['rekening']}`\nUnggah screenshot bukti transfer pada tautan di bawah.";

        return implode("\n\n", [
            $this->header('KONFIRMASI PESANAN & TAGIHAN DP'),
            "Halo *{$nama}* 👋\nTerima kasih telah memesan! Pesanan Anda telah kami catat dengan rincian berikut:\n\n"
            ."• No. Invoice : `{$trx->nomor_invoice}`\n"
            ."• Batas Bayar : *{$batas}*\n"
            .$infoPenerimaan,
            $this->rincianItemBlock($trx),
            $this->ringkasanKeuanganBlock($trx, false),
            $instruksiBayar."\n🔗 *Link Bayar & Lacak:*\n{$linkLacak}",
            $this->infoKasirDanTokoBlock($trx, null, ! $isDiantar),
        ]);
    }

    /**
     * WA #2 - #6: Notifikasi Dinamis untuk Setiap Perubahan Status Pesanan.
     * Mengembalikan [jenis_pesan, isi_pesan] atau [null, null].
     */
    public function untukStatus(
        Transaksi $trx,
        string $status,
        ?User $actor = null,
        bool $dpBaruLunas = false
    ): array {
        $trx->loadMissing(['pelanggan', 'user', 'detailTransaksis.produkRoti']);

        $nama = $trx->pelanggan->nama ?? 'Pelanggan';
        $isDiantar = ($trx->metode_pengiriman ?? 'ambil_toko') === 'diantar';
        $linkLacak = $trx->kode_tracking ? route('lacak.show', $trx->kode_tracking) : url('/');
        $linkStruk = $trx->kode_tracking ? route('lacak.berhasil', $trx->kode_tracking) : $linkLacak;
        $estimasi = $trx->waktu_ambil
            ? $trx->waktu_ambil->format('d M Y, H:i').' WIB'
            : 'Segera dikonfirmasi oleh kasir';
        $catatanOp = $trx->info_operasional
            ? "\n💬 *Info Kasir/Kurir:* {$trx->info_operasional}"
            : '';

        return match ($status) {
            'masuk_antrean' => [
                'notif_antrean',
                implode("\n\n", [
                    $this->header($dpBaruLunas ? 'DP LUNAS • MASUK ANTREAN DAPUR' : 'UPDATE STATUS • ANTREAN DAPUR'),
                    "Halo *{$nama}* 👋\n"
                    .($dpBaruLunas ? "✅ *Pembayaran DP Anda telah terverifikasi LUNAS!*\n" : '')
                    ."Saat ini dapur kami sedang ramai, sehingga pesanan `{$trx->nomor_invoice}` telah masuk ke *ANTREAN PRODUKSI*.\n\n"
                    ."• Status        : ⏳ *Masuk Antrean Dapur*\n"
                    ."• Estimasi Siap : *{$estimasi}*{$catatanOp}",
                    $this->rincianItemBlock($trx),
                    $this->ringkasanKeuanganBlock($trx, true),
                    "🔗 *Pantau Progres & Cetak Bukti:*\n{$linkLacak}",
                    $this->infoKasirDanTokoBlock($trx, $actor, ! $isDiantar),
                ]),
            ],

            'diproses' => [
                $dpBaruLunas ? 'struk_pembelian' : 'notif_baking',
                implode("\n\n", [
                    $this->header($dpBaruLunas ? 'DP TERVERIFIKASI • PESANAN DIPROSES' : 'UPDATE STATUS • SEDANG DIBUAT'),
                    "Halo *{$nama}* 👋\n"
                    .($dpBaruLunas ? "✅ *Pembayaran DP Anda berhasil terverifikasi!*\n" : '')
                    ."Pesanan `{$trx->nomor_invoice}` saat ini sedang ditangani oleh dapur kami.\n\n"
                    ."• Status        : 👩‍🍳 *".($isDiantar ? 'Persiapan & Baking' : 'Sedang Dibuat')."*\n"
                    ."• Estimasi Siap : *{$estimasi}*{$catatanOp}",
                    $this->rincianItemBlock($trx),
                    $this->ringkasanKeuanganBlock($trx, true),
                    "🧾 *Bukti Bayar / Lacak Pesanan:*\n{$linkStruk}",
                    $this->infoKasirDanTokoBlock($trx, $actor, ! $isDiantar),
                ]),
            ],

            'siap_diambil' => [
                'notif_siap_ambil',
                implode("\n\n", [
                    $this->header('ROTI MATANG • READY / SIAP DIAMBIL'),
                    "Halo *{$nama}* 🎉\nKabar gembira! Roti pesanan `{$trx->nomor_invoice}` sudah *READY & SIAP DIAMBIL* di toko kami.\n\n"
                    ."• Status      : 🛍️ *Ready / Siap Diambil*\n"
                    ."• Jadwal Siap : *{$estimasi}*{$catatanOp}",
                    $this->rincianItemBlock($trx),
                    $this->ringkasanKeuanganBlock($trx, true),
                    "💡 _Tunjukkan pesan atau nomor invoice ini kepada kasir saat pengambilan._\n🔗 {$linkLacak}",
                    $this->infoKasirDanTokoBlock($trx, $actor, true),
                ]),
            ],

            'dikirim' => [
                'notif_pengantaran',
                implode("\n\n", [
                    $this->header('ROTI SELESAI BAKING • SEDANG DIANTAR'),
                    "Halo *{$nama}* 🛵\nPesanan `{$trx->nomor_invoice}` sudah selesai dipanggang dan *SEDANG DIANTAR KURIR* menuju alamat Anda.\n\n"
                    ."• Status        : 🛵 *Sedang Diantar Kurir*\n"
                    ."• Alamat Tujuan : ".($trx->alamat_pengiriman ?? $trx->pelanggan->alamat ?? '-')."{$catatanOp}",
                    $this->rincianItemBlock($trx),
                    $this->ringkasanKeuanganBlock($trx, true),
                    "📱 _Mohon pastikan nomor WhatsApp Anda aktif agar kurir mudah menghubungi._\n🔗 {$linkLacak}",
                    $this->infoKasirDanTokoBlock($trx, $actor, false),
                ]),
            ],

            'selesai' => [
                'notif_selesai',
                implode("\n\n", [
                    $this->header('TRANSAKSI SELESAI & LUNAS'),
                    "Halo *{$nama}* ✨\nPesanan `{$trx->nomor_invoice}` telah *SELESAI & LUNAS*.\nTerima kasih telah mempercayakan roti pilihan Anda kepada kami!",
                    $this->rincianItemBlock($trx),
                    $this->ringkasanKeuanganBlock($trx, true),
                    "🧾 *Struk Digital Anda:*\n{$linkStruk}",
                    $this->infoKasirDanTokoBlock($trx, $actor, false),
                ]),
            ],

            'batal' => [
                'notif_batal',
                implode("\n\n", [
                    $this->header('PEMBERITAHUAN PEMBATALAN PESANAN'),
                    "Halo *{$nama}*,\nMohon maaf, pesanan `{$trx->nomor_invoice}` berstatus *DIBATALKAN* (batas waktu pembayaran DP telah berakhir atau dibatalkan oleh toko).{$catatanOp}\n\n"
                    .'Anda dapat melakukan pemesanan kembali kapan saja melalui website kami.',
                    $this->infoKasirDanTokoBlock($trx, $actor, false),
                ]),
            ],

            default => [null, null],
        };
    }
}
