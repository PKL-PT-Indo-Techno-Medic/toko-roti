<?php

namespace App\Console\Commands;

use App\Models\Transaksi;
use App\Services\OrderStatusService;
use Illuminate\Console\Command;
use Throwable;

class CancelExpiredOrders extends Command
{
    protected $signature = 'tokoroti:cancel-expired-orders';

    protected $description = 'Batalkan otomatis pesanan menunggu_dp yang melewati batas_bayar_dp dan kembalikan stok reservasi';

    public function handle(OrderStatusService $orderStatusService): int
    {
        $expiredOrders = Transaksi::where('status_pesanan', 'menunggu_dp')
            ->whereNotNull('batas_bayar_dp')
            ->where('batas_bayar_dp', '<=', now())
            ->get();

        $jumlahBatal = 0;

        foreach ($expiredOrders as $trx) {
            try {
                $orderStatusService->updateStatus($trx, 'batal', null, 'cron_expired_dp');
                $jumlahBatal++;
            } catch (Throwable $e) {
                $this->error("Gagal membatalkan {$trx->nomor_invoice}: {$e->getMessage()}");
            }
        }

        $this->info("Selesai memeriksa pesanan kedaluwarsa. Total dibatalkan: {$jumlahBatal}.");

        return self::SUCCESS;
    }
}
