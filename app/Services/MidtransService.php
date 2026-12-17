<?php

namespace App\Services;

use App\Models\PengaturanToko;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MidtransService
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.midtrans.server_key'));
    }

    private function baseApiUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Membuat tagihan Dynamic QRIS melalui Midtrans Core API (POST /v2/charge).
     * Mengembalikan URL gambar QRIS asli yang langsung dirender di layar pelanggan.
     */
    public function createQrisDpCharge(Transaksi $transaksi): array
    {
        if (! $this->isConfigured()) {
            return [
                'success' => false,
                'message' => 'MIDTRANS_SERVER_KEY belum diisi di .env.',
            ];
        }

        $serverKey = (string) config('services.midtrans.server_key');
        $isProduction = (bool) config('services.midtrans.is_production', false);

        // Guard anti salah konfigurasi Sandbox vs Production
        if (! $isProduction && ! str_starts_with($serverKey, 'SB-')) {
            Log::warning('MIDTRANS_IS_PRODUCTION=false tetapi MIDTRANS_SERVER_KEY tidak diawali SB-.');
        } elseif ($isProduction && str_starts_with($serverKey, 'SB-')) {
            Log::warning('MIDTRANS_IS_PRODUCTION=true tetapi MIDTRANS_SERVER_KEY masih kunci Sandbox (SB-).');
        }

        $batasMenit = PengaturanToko::batasBayarDpMenit();
        $grossAmount = (int) round((float) $transaksi->nominal_dp);
        $acquirer = (string) config('services.midtrans.qris_acquirer', 'gopay');

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id'     => $transaksi->nomor_invoice,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $transaksi->pelanggan->nama ?? 'Pelanggan',
                'phone'      => $transaksi->pelanggan->no_whatsapp ?? '',
            ],
            'item_details' => [
                [
                    'id'       => 'DP-'.$transaksi->id,
                    'price'    => $grossAmount,
                    'quantity' => 1,
                    'name'     => substr('DP Pesanan '.$transaksi->nomor_invoice, 0, 50),
                ],
            ],
            'qris' => [
                'acquirer' => $acquirer,
            ],
            'custom_expiry' => [
                'order_time'      => now()->format('Y-m-d H:i:s O'),
                'expiry_duration' => $batasMenit,
                'unit'            => 'minute',
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->post($this->baseApiUrl().'/v2/charge', $payload);

            $data = $response->json();

            if (! $response->successful() || ! in_array((string) data_get($data, 'status_code'), ['200', '201'], true)) {
                Log::warning('Midtrans Core API QRIS gagal', [
                    'invoice' => $transaksi->nomor_invoice,
                    'body'    => $response->body(),
                ]);

                return [
                    'success' => false,
                    'message' => data_get($data, 'status_message', 'Gagal membuat QRIS Midtrans.'),
                ];
            }

            $actions = collect(data_get($data, 'actions', []));
            $qrisUrl = ($actions->firstWhere('name', 'generate-qr-code')['url'] ?? null)
                ?? ($actions->firstWhere('name', 'generate-qr-code-v2')['url'] ?? null);

            return [
                'success'                 => ! empty($qrisUrl),
                'qris_url'                => $qrisUrl,
                'qris_string'             => data_get($data, 'qr_string'),
                'midtrans_transaction_id' => data_get($data, 'transaction_id'),
                'message'                 => 'QRIS dinamis berhasil dibuat.',
            ];
        } catch (Throwable $e) {
            Log::error('Exception saat menghubungi Midtrans Core API', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Koneksi ke Midtrans gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Pengecekan Status Aktif (Server-to-Server Pull: GET /v2/{order_id}/status).
     * Menjamin auto-verifikasi tetap berjalan di localhost / saat webhook terlambat.
     */
    public function fetchTransactionStatus(string $orderId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(10)
                ->get($this->baseApiUrl()."/v2/{$orderId}/status");

            return $response->successful() ? $response->json() : null;
        } catch (Throwable $e) {
            Log::warning('Gagal cek status aktif Midtrans', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Lapis Keamanan #2: Verifikasi Signature SHA-512 resmi Webhook Midtrans.
     * PENTING: $grossAmount harus string persis kiriman Midtrans (misal "25000.00").
     */
    public function verifyWebhookSignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey
    ): bool {
        $serverKey = (string) config('services.midtrans.server_key');
        if (empty($serverKey) || empty($signatureKey)) {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    /**
     * Lapis Keamanan #3: Anti-Tampering Pencocokan Nominal DP.
     */
    public function isAmountValid(Transaksi $transaksi, string|int|float $grossAmount): bool
    {
        return (int) round((float) $grossAmount) === (int) round((float) $transaksi->nominal_dp);
    }

    /**
     * Membatalkan / menghanguskan QRIS di server Midtrans (POST /v2/{order_id}/cancel)
     * agar pelanggan tidak bisa telanjur membayar QRIS dari transaksi yang sudah dibatalkan.
     */
    public function cancelTransaction(string $orderId): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(10)
                ->post($this->baseApiUrl()."/v2/{$orderId}/cancel");

            $statusCode = (string) $response->json('status_code', '');

            // 200 = berhasil dibatalkan; 412 = sudah expire/batal sebelumnya di Midtrans
            return $response->successful() && in_array($statusCode, ['200', '412'], true);
        } catch (Throwable $e) {
            Log::warning('Gagal menghubungi API Cancel Midtrans', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
