<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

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
     * Kirim pesan teks melalui Fonnte WhatsApp API.
     */
    public function sendTextMessage(string $to, string $message): array
    {
        $normalized = self::normalizePhone($to);

        if (config('services.whatsapp.mock')) {
            return [
                'success' => true,
                'response' => json_encode(['mode' => 'mock', 'to' => $normalized]),
            ];
        }

        $token = (string) config('services.whatsapp.fonnte_token');
        $url = (string) config('services.whatsapp.fonnte_url', 'https://api.fonnte.com/send');

        if (empty($token)) {
            return [
                'success' => false,
                'response' => 'Konfigurasi WHATSAPP_FONNTE_TOKEN belum diisi di .env.',
            ];
        }

        try {
            // Fonnte wajib menerima token langsung di header Authorization tanpa prefix "Bearer"
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(6)
                ->post($url, [
                    'target' => $normalized,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $json = $response->json();
            $isSuccess = $response->successful() && (bool) data_get($json, 'status', false);

            return [
                'success' => $isSuccess,
                'response' => $response->body(),
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'response' => 'Koneksi ke Fonnte API gagal: '.$e->getMessage(),
            ];
        }
    }
}
