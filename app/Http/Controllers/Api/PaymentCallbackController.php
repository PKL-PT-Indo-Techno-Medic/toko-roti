<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\MidtransService;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentCallbackController extends Controller
{
    public function handleMidtrans(
        Request $request,
        MidtransService $midtransService,
        OrderStatusService $orderStatusService
    ) {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = (string) $request->input('fraud_status', 'accept');
        $transactionId = (string) $request->input('transaction_id', '');

        // 1. Autentikasi Kriptografi SHA-512
        if (! $midtransService->verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Webhook Midtrans DITOLAK: signature tidak cocok', ['order_id' => $orderId]);

            return response()->json(['message' => 'Unauthorized signature.'], 403);
        }

        $transaksi = Transaksi::where('nomor_invoice', $orderId)->first();
        if (! $transaksi) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        // 2. Validasi Integritas Nominal (Anti-Tampering)
        if (! $midtransService->isAmountValid($transaksi, $grossAmount)) {
            Log::alert('Webhook Midtrans DITOLAK: nominal bayar tidak sesuai DP!', [
                'order_id' => $orderId,
                'expected_dp' => $transaksi->nominal_dp,
                'received_amt' => $grossAmount,
            ]);

            return response()->json(['message' => 'Nominal pembayaran tidak valid.'], 422);
        }

        // 3. Proses Pembayaran Berhasil (Settlement / Capture)
        if (in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept') {
            $orderStatusService->confirmDpPaid(
                $transaksi,
                null,
                'webhook_midtrans_qris',
                midtransTransactionId: $transactionId
            );
        }
        // 4. Proses Pembayaran Kedaluwarsa / Batal
        elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            if ($transaksi->status_pesanan === 'menunggu_dp') {
                $orderStatusService->updateStatus($transaksi, 'batal', null, 'webhook_midtrans_expire');
            }
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
