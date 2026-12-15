<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppJob;
use App\Models\WhatsappLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WhatsappLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $jenis = $request->query('jenis');

        $logs = WhatsappLog::query()
            ->with('transaksi')
            ->when($search !== '', function ($q) use ($search) {
                $needle = '%'.mb_strtolower($search).'%';
                $q->where(function ($sub) use ($needle, $search) {
                    $sub->where('tujuan_nomor', 'like', "%{$search}%")
                        ->orWhereRaw('LOWER(isi_pesan) LIKE ?', [$needle])
                        ->orWhereHas('transaksi', fn ($tq) => $tq->whereRaw('LOWER(nomor_invoice) LIKE ?', [$needle]));
                });
            })
            ->when(in_array($status, ['antrean', 'terkirim', 'gagal'], true), fn ($q) => $q->where('status_kirim', $status))
            ->when(in_array($jenis, ['struk_pembelian', 'notif_siap_ambil', 'rekap_harian', 'webhook_masuk'], true), fn ($q) => $q->where('jenis_pesan', $jenis))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => WhatsappLog::count(),
            'antrean' => WhatsappLog::where('status_kirim', 'antrean')->count(),
            'terkirim' => WhatsappLog::where('status_kirim', 'terkirim')->count(),
            'gagal' => WhatsappLog::where('status_kirim', 'gagal')->count(),
        ];

        return view('operasional.whatsapp.index', [
            'logs' => $logs,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
            'jenis' => $jenis,
        ]);
    }

    public function retry(WhatsappLog $whatsappLog): RedirectResponse
    {
        if ($whatsappLog->jenis_pesan === 'webhook_masuk') {
            return redirect()
                ->back()
                ->with('error', 'Pesan webhook masuk tidak dapat dikirim ulang sebagai pesan keluar.');
        }

        if ($whatsappLog->status_kirim === 'terkirim') {
            return redirect()
                ->back()
                ->with('error', 'Pesan WhatsApp ini sudah berstatus terkirim.');
        }

        $this->dispatchRetry($whatsappLog);

        return redirect()
            ->back()
            ->with('status', "Pesan WhatsApp ke +{$whatsappLog->tujuan_nomor} dimasukkan kembali ke antrean kirim.");
    }

    public function retryAllFailed(): RedirectResponse
    {
        $failedLogs = WhatsappLog::query()
            ->where('status_kirim', 'gagal')
            ->where('jenis_pesan', '!=', 'webhook_masuk')
            ->get();

        if ($failedLogs->isEmpty()) {
            return redirect()
                ->route('operasional.whatsapp-logs.index')
                ->with('error', 'Tidak ada pesan WhatsApp gagal yang perlu dikirim ulang.');
        }

        foreach ($failedLogs as $log) {
            $this->dispatchRetry($log);
        }

        return redirect()
            ->route('operasional.whatsapp-logs.index')
            ->with('status', "{$failedLogs->count()} pesan WhatsApp gagal berhasil dimasukkan kembali ke antrean.");
    }

    private function dispatchRetry(WhatsappLog $whatsappLog): void
    {
        $whatsappLog->update([
            'status_kirim' => 'antrean',
        ]);

        SendWhatsAppJob::dispatch(
            $whatsappLog->transaksi_id,
            $whatsappLog->tujuan_nomor,
            $whatsappLog->jenis_pesan,
            $whatsappLog->isi_pesan,
            $whatsappLog->id
        );
    }
}
