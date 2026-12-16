<?php

namespace App\Services;

use App\Models\PengaturanToko;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Http;
use Throwable;

class MidtransService
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.midtrans.server_key'))
            && ! empty(config('services.midtrans.client_key'));
    }

    public function snapJsUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Membuat Snap Token & Payment URL senilai nominal_dp.
     * Jika kunci Midtrans belum diisi di .env, otomatis mengembalikan mode manual.
     */
    public function createDpTransaction(Transaksi $transaksi): array
    {
        if (! $this->isConfigured()) {
            return [
                'success'     => false,
                'mode'        => 'manual',
                'snap_token'  => null,
                'payment_url' => null,
                'message'     => 'Midtrans belum dikonfigurasi, beralih ke pembayaran transfer manual.',
            ];
        }

        $endpoint = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $batasMenit = PengaturanToko::batasBayarDpMenit();

        $payload = [
            'transaction_details' => [
                'order_id'     => $transaksi->nomor_invoice,
                'gross_amount' => (int) round((float) $transaksi->nominal_dp),
            ],
            'customer_details' => [
                'first_name' => $transaksi->pelanggan->nama ?? 'Pelanggan',
                'phone'      => $transaksi->pelanggan->no_whatsapp ?? '',
            ],
            'item_details' => [
                [
                    'id'       => 'DP-'.$transaksi->id,
                    'price'    => (int) round((float) $transaksi->nominal_dp),
                    'quantity' => 1,
                    'name'     => 'DP Pesanan '.$transaksi->nomor_invoice,
                ],
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit'       => 'minutes',
                'duration'   => $batasMenit,
            ],
            'callbacks' => [
                'finish' => route('lacak.show', $transaksi->kode_tracking),
            ],
        ];

        try {
            // Autentikasi resmi Midtrans: HTTP Basic Auth (Username = Server Key, Password = kosong)
            $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(15)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return [
                    'success'     => true,
                    'mode'        => 'midtrans',
                    'snap_token'  => $response->json('token'),
                    'payment_url' => $response->json('redirect_url'),
                    'message'     => 'Snap token berhasil dibuat.',
                ];
            }

            return [
                'success'     => false,
                'mode'        => 'manual',
                'snap_token'  => null,
                'payment_url' => null,
                'message'     => 'Midtrans menolak permintaan: '.$response->body(),
            ];
        } catch (Throwable $e) {
            return [
                'success'     => false,
                'mode'        => 'manual',
                'snap_token'  => null,
                'payment_url' => null,
                'message'     => 'Koneksi Midtrans gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Verifikasi Signature SHA-512 resmi Webhook Midtrans.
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
}
