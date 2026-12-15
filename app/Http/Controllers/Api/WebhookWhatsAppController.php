<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappLog;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WebhookWhatsAppController extends Controller
{
    // Verifikasi GET dari Meta Cloud API
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        $token = $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = $request->query('hub_challenge', $request->query('hub.challenge'));

        if ($mode === 'subscribe' && $token === config('services.whatsapp.verify_token')) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response()->json(['message' => 'Token verifikasi tidak valid.'], 403);
    }

    // Menerima balasan/event POST dari WhatsApp Gateway (REQ-4.7)
    public function receive(Request $request)
    {
        $verifyHeader = $request->header('X-Webhook-Token');
        $expectedToken = config('services.whatsapp.verify_token');

        if (! $verifyHeader || ! hash_equals($expectedToken, $verifyHeader)) {
            return response()->json(['message' => 'Signature/token webhook tidak valid.'], 403);
        }

        $payload = $request->all();

        // Mendukung format Meta Cloud API maupun format uji sederhana
        $from = data_get($payload, 'entry.0.changes.0.value.messages.0.from')
            ?? data_get($payload, 'from');
        $body = data_get($payload, 'entry.0.changes.0.value.messages.0.text.body')
            ?? data_get($payload, 'message');

        if (! $from || ! $body) {
            return response()->json(['message' => 'Payload diabaikan (bukan pesan teks).'], 200);
        }

        WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => WhatsAppService::normalizePhone((string) $from),
            'jenis_pesan' => 'webhook_masuk',
            'isi_pesan' => (string) $body,
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'response_gateway' => json_encode($payload),
            'sent_at' => now(),
        ]);

        return response()->json(['status' => 'ok'], 200);
    }
}