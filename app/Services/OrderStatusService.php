<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    private const ALLOWED_TRANSITIONS = [
        'menunggu_dp'  => ['diproses', 'batal'],
        'diproses'     => ['siap_diambil', 'selesai', 'batal'],
        'siap_diambil' => ['selesai', 'batal'],
        'selesai'      => [],
        'batal'        => [],
    ];

    public function updateStatus(
        Transaksi $transaksi,
        string $statusBaru,
        ?User $actor = null,
        string $konteks = 'admin'
    ): Transaksi {
        return DB::transaction(function () use ($transaksi, $statusBaru, $actor, $konteks) {
            $lockedTrx = Transaksi::with(['detailTransaksis', 'pelanggan'])
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusLama = $lockedTrx->status_pesanan;

            if ($statusLama === $statusBaru) {
                throw ValidationException::withMessages([
                    'status_pesanan' => "Pesanan sudah berstatus '{$statusBaru}'.",
                ]);
            }

            $allowed = self::ALLOWED_TRANSITIONS[$statusLama] ?? [];
            if (! in_array($statusBaru, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status_pesanan' => "Perubahan status dari '{$statusLama}' ke '{$statusBaru}' tidak diizinkan.",
                ]);
            }

            // Kembalikan HANYA jumlah_dari_stok saat pesanan dibatalkan (anti stok hantu)
            if ($statusBaru === 'batal') {
                foreach ($lockedTrx->detailTransaksis as $detail) {
                    $produk = ProdukRoti::withTrashed()
                        ->where('id', $detail->produk_roti_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $produk) {
                        continue;
                    }

                    $qtyKembali = ($detail->jumlah_dari_stok > 0 || $detail->jumlah_perlu_dibuat > 0)
                        ? $detail->jumlah_dari_stok
                        : $detail->jumlah;

                    if ($qtyKembali > 0) {
                        $produk->increment('stok_harian', $qtyKembali);
                    }
                }
            }

            $lockedTrx->status_pesanan = $statusBaru;
            $lockedTrx->save();

            Log::info('Perubahan status pesanan berhasil', [
                'transaksi_id'  => $lockedTrx->id,
                'nomor_invoice' => $lockedTrx->nomor_invoice,
                'dari_status'   => $statusLama,
                'ke_status'     => $statusBaru,
                'actor_id'      => $actor?->id,
                'actor_name'    => $actor?->name ?? 'SISTEM',
                'actor_role'    => $actor?->role ?? 'system',
                'konteks_rute'  => $konteks,
            ]);

            // Pesan WA ke-3: Notifikasi Siap Diambil + Pengingat Sisa Tagihan Pelunasan
            if ($statusBaru === 'siap_diambil' && ! empty($lockedTrx->pelanggan?->no_whatsapp)) {
                $nama = $lockedTrx->pelanggan->nama ?? 'Pelanggan';
                $nomorWa = $lockedTrx->pelanggan->no_whatsapp;
                $invoice = $lockedTrx->nomor_invoice;
                $sisa = (float) $lockedTrx->sisa_tagihan;
                $linkLacak = $lockedTrx->kode_tracking
                    ? route('lacak.show', $lockedTrx->kode_tracking)
                    : url('/');

                $barisTagihan = $sisa > 0
                    ? "\nSisa pelunasan saat ambil: *Rp ".number_format($sisa, 0, ',', '.')."*"
                    : "\nStatus Pembayaran: *LUNAS*";

                $pesan = "Halo {$nama},\n"
                    ."Pesanan roti Anda *{$invoice}* sudah *SIAP DIAMBIL* di Toko Roti Makmur Sejahtera Abadi."
                    .$barisTagihan
                    ."\nDetail pesanan: {$linkLacak}\n"
                    ."Terima kasih telah berbelanja!";

                $this->queueWhatsApp($lockedTrx, $nomorWa, 'notif_siap_ambil', $pesan);
            }

            return $lockedTrx;
        });
    }

    /**
     * Konfirmasi DP Lunas (dipanggil otomatis oleh Webhook Midtrans atau manual oleh Admin).
     * Idempoten: aman jika webhook Midtrans masuk dua kali.
     */
    public function confirmDpPaid(
        Transaksi $transaksi,
        ?User $actor = null,
        string $konteks = 'webhook_midtrans'
    ): Transaksi {
        return DB::transaction(function () use ($transaksi, $actor, $konteks) {
            $lockedTrx = Transaksi::with('pelanggan')
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotensi: jika sudah diproses/lunas sebelumnya, abaikan tanpa error
            if ($lockedTrx->status_pesanan !== 'menunggu_dp') {
                return $lockedTrx;
            }

            $isLangsungLunas = (float) $lockedTrx->sisa_tagihan <= 0;

            $lockedTrx->status_pesanan = 'diproses';
            $lockedTrx->status_pembayaran = $isLangsungLunas ? 'lunas' : 'dp_lunas';
            $lockedTrx->nominal_bayar = $lockedTrx->nominal_dp;
            $lockedTrx->save();

            Log::info('DP Pesanan terkonfirmasi lunas', [
                'transaksi_id'  => $lockedTrx->id,
                'nomor_invoice' => $lockedTrx->nomor_invoice,
                'nominal_dp'    => $lockedTrx->nominal_dp,
                'sisa_tagihan'  => $lockedTrx->sisa_tagihan,
                'actor_name'    => $actor?->name ?? 'MIDTRANS_WEBHOOK',
                'konteks'       => $konteks,
            ]);

            // Pesan WA ke-2: Konfirmasi DP Diterima + Sisa Tagihan + Link Lacak
            if (! empty($lockedTrx->pelanggan?->no_whatsapp)) {
                $nama = $lockedTrx->pelanggan->nama ?? 'Pelanggan';
                $nomorWa = $lockedTrx->pelanggan->no_whatsapp;
                $linkLacak = $lockedTrx->kode_tracking
                    ? route('lacak.show', $lockedTrx->kode_tracking)
                    : url('/');
                $waktuAmbil = $lockedTrx->waktu_ambil
                    ? $lockedTrx->waktu_ambil->format('d M Y, H:i').' WIB'
                    : 'Sesuai konfirmasi';

                $pesan = "Halo {$nama},\n"
                    ."*DP LUNAS!* Pesanan Anda *{$lockedTrx->nomor_invoice}* telah kami terima dan sedang diproses.\n\n"
                    ."• Total Pesanan: Rp ".number_format((float) $lockedTrx->total_harga, 0, ',', '.')."\n"
                    ."• DP Dibayar: Rp ".number_format((float) $lockedTrx->nominal_dp, 0, ',', '.')."\n"
                    ."• Sisa Tagihan: *Rp ".number_format((float) $lockedTrx->sisa_tagihan, 0, ',', '.')."*\n"
                    ."• Jadwal Ambil: {$waktuAmbil}\n\n"
                    ."Pantau status pesanan Anda di:\n{$linkLacak}";

                $this->queueWhatsApp($lockedTrx, $nomorWa, 'struk_pembelian', $pesan);
            }

            return $lockedTrx;
        });
    }

    /**
     * Pelunasan sisa tagihan saat pelanggan datang mengambil roti di toko.
     */
    public function lunasiDanSelesaikan(
        Transaksi $transaksi,
        float $uangPelunasan,
        string $metodePelunasan,
        User $actor,
        string $konteks = 'kasir'
    ): Transaksi {
        return DB::transaction(function () use ($transaksi, $uangPelunasan, $metodePelunasan, $actor, $konteks) {
            $lockedTrx = Transaksi::with('pelanggan')
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedTrx->status_pesanan, ['diproses', 'siap_diambil'], true)) {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Pesanan tidak berada pada tahap yang dapat dilunasi.',
                ]);
            }

            $sisa = (float) $lockedTrx->sisa_tagihan;
            if ($uangPelunasan < $sisa) {
                throw ValidationException::withMessages([
                    'nominal_pelunasan' => 'Nominal pelunasan kurang dari sisa tagihan (Rp '.number_format($sisa, 0, ',', '.').').',
                ]);
            }

            $kembalian = $metodePelunasan === 'tunai' ? max(0, $uangPelunasan - $sisa) : 0;

            $lockedTrx->nominal_bayar = (float) $lockedTrx->nominal_dp + $uangPelunasan;
            $lockedTrx->kembalian = $kembalian;
            $lockedTrx->sisa_tagihan = 0;
            $lockedTrx->status_pembayaran = 'lunas';
            $lockedTrx->status_pesanan = 'selesai';
            $lockedTrx->user_id = $lockedTrx->user_id ?? $actor->id;
            $lockedTrx->save();

            Log::info('Pelunasan sisa tagihan dan penyelesaian pesanan berhasil', [
                'transaksi_id'     => $lockedTrx->id,
                'nomor_invoice'    => $lockedTrx->nomor_invoice,
                'uang_pelunasan'   => $uangPelunasan,
                'metode_pelunasan' => $metodePelunasan,
                'kembalian'        => $kembalian,
                'actor_id'         => $actor->id,
                'konteks'          => $konteks,
            ]);

            return $lockedTrx;
        });
    }

    public static function nextAllowedStatuses(string $currentStatus): array
    {
        return self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
    }

    private function queueWhatsApp(Transaksi $transaksi, string $nomorWa, string $jenisPesan, string $pesan): void
    {
        $log = WhatsappLog::create([
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => WhatsAppService::normalizePhone($nomorWa),
            'jenis_pesan' => $jenisPesan,
            'isi_pesan' => $pesan,
            'status_kirim' => 'antrean',
            'jumlah_percobaan' => 0,
        ]);

        SendWhatsAppJob::dispatch(
            $transaksi->id,
            $nomorWa,
            $jenisPesan,
            $pesan,
            $log->id
        )->afterCommit();
    }
}
