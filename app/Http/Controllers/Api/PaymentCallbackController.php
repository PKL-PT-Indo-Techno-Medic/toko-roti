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

        // 1. Validasi kriptografi SHA-512 resmi Midtrans
        if (! $midtransService->verifyWebhookSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Webhook Midtrans ditolak: signature tidak valid', ['order_id' => $orderId]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $transaksi = Transaksi::where('nomor_invoice', $orderId)->first();
        if (! $transaksi) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        // 2. Status berhasil bayar -> ubah ke 'diproses' + kirim WA Invoice DP Lunas
        if (in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept') {
            $orderStatusService->confirmDpPaid($transaksi, null, 'webhook_midtrans');
        }
        // 3. Status kedaluwarsa / dibatalkan / ditolak -> batal & kembalikan stok otomatis
        elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            if ($transaksi->status_pesanan === 'menunggu_dp') {
                $orderStatusService->updateStatus($transaksi, 'batal', null, 'webhook_midtrans_expire');
            }
        }

        return response()->json(['status' => 'ok'], 200);
    }
}
