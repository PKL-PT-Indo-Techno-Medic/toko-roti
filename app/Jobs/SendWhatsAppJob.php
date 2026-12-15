<?php

namespace App\Jobs;

use App\Models\WhatsappLog;
use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class SendWhatsAppJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public ?int $transaksiId,
        public string $tujuanNomor,
        public string $jenisPesan,
        public string $isiPesan,
        public ?int $logId = null
    ) {}

    public function handle(WhatsAppService $waService): void
    {
        $normalized = WhatsAppService::normalizePhone($this->tujuanNomor);

        $log = $this->logId
            ? WhatsappLog::find($this->logId)
            : null;

        if (! $log) {
            $log = WhatsappLog::create([
                'transaksi_id' => $this->transaksiId,
                'tujuan_nomor' => $normalized,
                'jenis_pesan' => $this->jenisPesan,
                'isi_pesan' => $this->isiPesan,
                'status_kirim' => 'antrean',
                'jumlah_percobaan' => 0,
            ]);
            $this->logId = $log->id;
        }

        $result = $waService->sendTextMessage($normalized, $this->isiPesan);

        $log->increment('jumlah_percobaan');
        $log->response_gateway = $result['response'];

        if ($result['success']) {
            $log->status_kirim = 'terkirim';
            $log->sent_at = now();
            $log->save();

            return;
        }

        $log->save();
        throw new RuntimeException('Gagal mengirim pesan WhatsApp: '.$result['response']);
    }

    public function failed(Throwable $exception): void
    {
        if ($this->logId) {
            WhatsappLog::where('id', $this->logId)->update([
                'status_kirim' => 'gagal',
                'response_gateway' => $exception->getMessage(),
            ]);
        }
    }
}