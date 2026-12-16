<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappLog;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

class WebhookWhatsAppController extends Controller
{
    public function receive(Request $request)
    {
        // 1. Validasi token rahasia dari query URL (?token=...)
        $expectedToken = (string) config('services.whatsapp.verify_token');
        $incomingToken = (string) $request->query('token', '');

        if (empty($expectedToken) || ! hash_equals($expectedToken, $incomingToken)) {
            return response()->json(['message' => 'Token webhook tidak valid.'], 403);
        }

        // Ambil payload JSON secara aman (baik dengan header JSON maupun raw body)
        $payload = $request->all();
        if (empty($payload)) {
            $payload = json_decode($request->getContent(), true) ?? [];
        }

        // 2. Validasi nomor device toko (jika diatur di .env)
        $expectedDevice = WhatsAppService::normalizePhone((string) config('services.whatsapp.device_number', ''));
        $incomingDevice = WhatsAppService::normalizePhone((string) data_get($payload, 'device', ''));

        if ($expectedDevice !== '' && $incomingDevice !== '' && $expectedDevice !== $incomingDevice) {
            return response()->json(['message' => 'Device pengirim tidak dikenali.'], 403);
        }

        $sender = data_get($payload, 'sender');
        $message = data_get($payload, 'message');

        // Abaikan event non-pesan (misal ping atau update status koneksi)
        if (empty($sender) || $message === null || $message === '') {
            return response()->json(['status' => 'ignored'], 200);
        }

        WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => WhatsAppService::normalizePhone((string) $sender),
            'jenis_pesan' => 'webhook_masuk',
            'isi_pesan' => (string) $message,
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'response_gateway' => json_encode($payload),
            'sent_at' => now(),
        ]);

        return response()->json(['status' => 'ok'], 200);
    }
}