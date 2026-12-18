<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use App\Models\WhatsappLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    /**
     * Aturan Transisi Status Bercabang sesuai metode_pengiriman.
     */
    public static function nextAllowedStatuses(string $currentStatus, string $metodePengiriman = 'ambil_toko'): array
    {
        $isDiantar = $metodePengiriman === 'diantar';

        return match ($currentStatus) {
            'menunggu_dp'   => ['masuk_antrean', 'diproses', 'batal'],
            'masuk_antrean' => ['diproses', 'batal'],
            'diproses'      => $isDiantar
                ? ['dikirim', 'selesai', 'batal']
                : ['siap_diambil', 'selesai', 'batal'],
            'siap_diambil'  => ['selesai', 'batal'],
            'dikirim'       => ['selesai', 'batal'],
            default         => [], // selesai & batal bersifat final
        };
    }

    /**
     * Mengubah status pesanan + opsional menyetel estimasi waktu_ambil & info_operasional oleh Kasir.
     */
    public function updateStatus(
        Transaksi $transaksi,
        string $statusBaru,
        ?User $actor = null,
        string $konteks = 'admin',
        ?string $waktuAmbilKasir = null,
        ?string $infoOperasional = null
    ): Transaksi {
        return DB::transaction(function () use ($transaksi, $statusBaru, $actor, $konteks, $waktuAmbilKasir, $infoOperasional) {
            $lockedTrx = Transaksi::with(['detailTransaksis', 'pelanggan'])
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusLama = $lockedTrx->status_pesanan;
            $metode = $lockedTrx->metode_pengiriman ?? 'ambil_toko';

            if ($statusLama === $statusBaru) {
                throw ValidationException::withMessages([
                    'status_pesanan' => "Pesanan sudah berstatus '{$statusBaru}'.",
                ]);
            }

            $allowed = self::nextAllowedStatuses($statusLama, $metode);
            if (! in_array($statusBaru, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status_pesanan' => "Transisi dari '{$statusLama}' ke '{$statusBaru}' tidak valid untuk metode '{$metode}'.",
                ]);
            }

            // Kembalikan HANYA porsi stok etalase saat batal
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

            // Kasir/Admin dapat menetapkan atau memperbarui estimasi waktu selesai / ambil
            if (! empty($waktuAmbilKasir)) {
                $lockedTrx->waktu_ambil = Carbon::parse($waktuAmbilKasir);
            }

            if ($infoOperasional !== null && trim($infoOperasional) !== '') {
                $lockedTrx->info_operasional = trim($infoOperasional);
            }

            $lockedTrx->status_pesanan = $statusBaru;
            $lockedTrx->save();

            $this->safeLog('info', 'Status pesanan diperbarui', [
                'transaksi_id'      => $lockedTrx->id,
                'nomor_invoice'     => $lockedTrx->nomor_invoice,
                'metode_pengiriman' => $metode,
                'dari_status'       => $statusLama,
                'ke_status'         => $statusBaru,
                'waktu_ambil'       => $lockedTrx->waktu_ambil?->toDateTimeString(),
                'actor'             => $actor?->name ?? 'SISTEM',
                'konteks'           => $konteks,
            ]);

            // Kirim notifikasi WhatsApp otomatis lewat Fonnte setelah commit DB
            $this->dispatchStatusWhatsApp($lockedTrx, $statusBaru, $actor);

            return $lockedTrx;
        });
    }

    /**
     * Konfirmasi DP Lunas -> langsung masuk 'masuk_antrean' (jika ramai) atau 'diproses'.
     */
    public function confirmDpPaid(
        Transaksi $transaksi,
        ?User $actor = null,
        string $konteks = 'webhook_midtrans',
        bool $dapurRamai = false,
        ?string $waktuAmbilKasir = null,
        ?string $infoOperasional = null,
        ?string $midtransTransactionId = null
    ): Transaksi {
        return DB::transaction(function () use ($transaksi, $actor, $konteks, $dapurRamai, $waktuAmbilKasir, $infoOperasional, $midtransTransactionId) {
            $lockedTrx = Transaksi::with('pelanggan')
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotensi ketat: jika sudah diproses oleh Webhook atau Polling sebelumnya, hentikan aman
            if ($lockedTrx->status_pesanan !== 'menunggu_dp') {
                return $lockedTrx;
            }

            $isLangsungLunas = (float) $lockedTrx->sisa_tagihan <= 0;
            $statusTujuan = $dapurRamai ? 'masuk_antrean' : 'diproses';

            $lockedTrx->status_pesanan = $statusTujuan;
            $lockedTrx->status_pembayaran = $isLangsungLunas ? 'lunas' : 'dp_lunas';
            $lockedTrx->nominal_bayar = $lockedTrx->nominal_dp;
            $lockedTrx->dp_paid_at = now();

            if (! empty($midtransTransactionId)) {
                $lockedTrx->midtrans_transaction_id = $midtransTransactionId;
            }

            if (! empty($waktuAmbilKasir)) {
                $lockedTrx->waktu_ambil = Carbon::parse($waktuAmbilKasir);
            }

            if ($infoOperasional !== null && trim($infoOperasional) !== '') {
                $lockedTrx->info_operasional = trim($infoOperasional);
            }

            $lockedTrx->save();

            $this->safeLog('info', 'DP Lunas terkonfirmasi secara ketat', [
                'transaksi_id'            => $lockedTrx->id,
                'nomor_invoice'           => $lockedTrx->nomor_invoice,
                'midtrans_transaction_id' => $lockedTrx->midtrans_transaction_id,
                'dp_paid_at'              => $lockedTrx->dp_paid_at?->toDateTimeString(),
                'status_tujuan'           => $statusTujuan,
                'actor'                   => $actor?->name ?? 'MIDTRANS_AUTO',
                'konteks'                 => $konteks,
            ]);

            $this->dispatchStatusWhatsApp($lockedTrx, $statusTujuan, $actor, dpBaruLunas: true);

            return $lockedTrx;
        });
    }

    /**
     * Pembatalan pembayaran secara mandiri oleh pelanggan di halaman QRIS.
     * Record transaksi TETAP TERSIMPAN untuk audit, stok reservasi dikembalikan 1x.
     */
    public function cancelPaymentByCustomer(Transaksi $transaksi): Transaksi
    {
        return DB::transaction(function () use ($transaksi) {
            $lockedTrx = Transaksi::with(['detailTransaksis.produkRoti', 'pelanggan'])
                ->where('id', $transaksi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTrx->status_pesanan !== 'menunggu_dp') {
                return $lockedTrx;
            }

            // Kembalikan HANYA porsi stok yang sempat direservasi agar keranjang bisa di-checkout ulang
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

            $lockedTrx->status_pesanan = 'batal';
            $lockedTrx->status_pembayaran = 'dibatalkan';
            $lockedTrx->info_operasional = 'Pembayaran dibatalkan oleh pelanggan (keranjang dipulihkan)';
            $lockedTrx->save();

            $this->safeLog('info', 'Pembayaran DP dibatalkan mandiri oleh pelanggan', [
                'transaksi_id' => $lockedTrx->id,
                'nomor_invoice' => $lockedTrx->nomor_invoice,
            ]);

            return $lockedTrx;
        });
    }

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

            if (! in_array($lockedTrx->status_pesanan, ['diproses', 'siap_diambil', 'dikirim'], true)) {
                throw ValidationException::withMessages([
                    'status_pesanan' => 'Pesanan tidak berada pada tahap yang dapat dilunasi.',
                ]);
            }

            $sisa = (float) $lockedTrx->sisa_tagihan;
            if ($uangPelunasan < $sisa) {
                throw ValidationException::withMessages([
                    'nominal_pelunasan' => 'Nominal pelunasan kurang dari sisa tagihan.',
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

            $this->safeLog('info', 'Pelunasan dan penyelesaian pesanan berhasil', [
                'transaksi_id' => $lockedTrx->id,
                'actor_id'     => $actor->id,
                'konteks'      => $konteks,
            ]);

            $this->dispatchStatusWhatsApp($lockedTrx, 'selesai', $actor);

            return $lockedTrx;
        });
    }

    /**
     * Builder Pesan WhatsApp Fonnte yang terpusat via WhatsAppMessageFormatter.
     * Wajib berjalan SETELAH commit DB dan dibungkus try/catch (KnF.13).
     */
    private function dispatchStatusWhatsApp(
        Transaksi $trx,
        string $status,
        ?User $actor = null,
        bool $dpBaruLunas = false
    ): void {
        $nomorWa = $trx->pelanggan?->no_whatsapp;
        if (empty($nomorWa)) {
            return;
        }

        $transaksiId = $trx->id;
        $actorId = $actor?->id;

        DB::afterCommit(function () use ($transaksiId, $nomorWa, $status, $actorId, $dpBaruLunas) {
            try {
                $freshTrx = Transaksi::with(['pelanggan', 'user', 'detailTransaksis.produkRoti'])->find($transaksiId);
                if (! $freshTrx) {
                    return;
                }

                $actorObj = $actorId ? User::find($actorId) : null;

                [$jenisPesan, $isiPesan] = app(WhatsAppMessageFormatter::class)
                    ->untukStatus($freshTrx, $status, $actorObj, $dpBaruLunas);

                if ($jenisPesan && $isiPesan) {
                    $normalizedPhone = WhatsAppService::normalizePhone($nomorWa);
                    $waLog = WhatsappLog::create([
                        'transaksi_id' => $freshTrx->id,
                        'tujuan_nomor' => $normalizedPhone,
                        'jenis_pesan' => $jenisPesan,
                        'isi_pesan' => $isiPesan,
                        'status_kirim' => 'antrean',
                        'jumlah_percobaan' => 0,
                    ]);

                    SendWhatsAppJob::dispatch(
                        $freshTrx->id,
                        $normalizedPhone,
                        $jenisPesan,
                        $isiPesan,
                        $waLog->id
                    );
                }
            } catch (\Throwable $e) {
                $this->safeLog('error', 'Gagal menyusun atau mendispatch notifikasi WhatsApp', [
                    'transaksi_id' => $transaksiId,
                    'status' => $status,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    private function safeLog(string $level, string $message, array $context = []): void
    {
        try {
            Log::log($level, $message, $context);
        } catch (\Throwable $e) {
            error_log("[{$level}] {$message} ".json_encode($context));
        }
    }
}
