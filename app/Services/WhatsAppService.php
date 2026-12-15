<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * Normalisasi nomor telepon ke format internasional 62xxxx (REQ-4.1).
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Kirim pesan teks melalui Meta WhatsApp Cloud API.
     */
    public function sendTextMessage(string $to, string $message): array
    {
        $normalized = self::normalizePhone($to);

        // Mode simulasi lokal bila kredensial Meta belum diisi
        if (config('services.whatsapp.mock')) {
            return [
                'success' => true,
                'response' => json_encode([
                    'mode' => 'mock',
                    'to' => $normalized,
                    'status' => 'accepted',
                ]),
            ];
        }

        $url = rtrim(config('services.whatsapp.api_url'), '/').'/'
            .config('services.whatsapp.phone_number_id').'/messages';

        $response = Http::withToken(config('services.whatsapp.token'))
            ->timeout(15)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $normalized,
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

        return [
            'success' => $response->successful(),
            'response' => $response->body(),
        ];
    }
}
