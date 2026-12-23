<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicCheckoutRequest;
use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\PengaturanToko;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use App\Services\MidtransService;
use App\Services\OrderStatusService;
use App\Services\ProductionLeadTimeService;
use App\Services\TransaksiService;
use App\Services\WhatsAppMessageFormatter;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    public function __construct(
        private readonly TransaksiService $transaksiService,
    ) {}

    /**
     * Render halaman utama toko roti dengan data katalog langsung dari database.
     */
    public function index(): View
    {
        $bakery = $this->readBakeryStaticData();
        $catalog = $this->buildCatalogPayload();
        $toko = PengaturanToko::allCached();
        $namaToko = $toko['nama_toko'] ?? 'Toko Roti Makmur Sejahtera Abadi';

        $recentInvoiceCodes = Transaksi::query()
            ->latest('id')
            ->limit(3)
            ->pluck('nomor_invoice')
            ->values()
            ->all();

        return view('welcome', [
            'bakery' => $bakery,
            'namaToko' => $namaToko,
            'categories' => $catalog['categories'],
            'products' => $catalog['products'],
            'initialData' => [
                'categories' => $catalog['categories'],
                'products' => $catalog['products'],
                'storeSettings' => $catalog['storeSettings'],
                'recentInvoiceCodes' => $recentInvoiceCodes,
                'checkoutUrl' => route('publik.checkout.store'),
                'statusUrl' => route('public.order.status'),
                'catalogUrl' => route('public.catalog'),
            ],
        ]);
    }

    /**
     * Kembalikan katalog kategori dan produk aktif dalam format JSON.
     */
    public function catalog(): JsonResponse
    {
        return response()->json($this->buildCatalogPayload());
    }

    /**
     * Proses checkout mandiri pelanggan tanpa akun secara atomik.
     */
    public function checkout(PublicCheckoutRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->transaksiService->createTransaction([
            'user_id' => null,
            'nama' => $validated['nama'],
            'no_whatsapp' => $validated['no_whatsapp'],
            'alamat' => $validated['alamat'] ?? null,
            'tipe_pesanan' => $validated['tipe_pesanan'],
            'status_pesanan' => 'diproses',
            'metode_pembayaran' => $validated['metode_pembayaran'],
            'waktu_ambil' => $validated['waktu_ambil'] ?? null,
            'nominal_bayar' => $validated['nominal_bayar'] ?? null,
            'items' => $validated['items'],
            'use_lead_time' => true,
        ]);

        $order = $this->formatOrderPayload($result['transaksi']);

        return response()->json([
            'message' => "Pesanan {$order['nomor_invoice']} berhasil dicatat!",
            'order' => $order,
            'stocks' => $result['stocks'],
        ], 201);
    }

    /**
     * Lacak status pesanan publik berdasarkan nomor invoice (F.22).
     */
    public function status(Request $request): JsonResponse
    {
        $invoice = strtoupper(trim((string) $request->query('invoice', '')));

        if ($invoice === '') {
            return response()->json([
                'message' => 'Masukkan nomor invoice terlebih dahulu (contoh: INV-20261215-0001).',
            ], 422);
        }

        $transaksi = Transaksi::query()
            ->with([
                'pelanggan',
                'detailTransaksis.produkRoti',
                'whatsappLogs' => fn ($query) => $query->latest('id'),
            ])
            ->whereRaw('UPPER(nomor_invoice) = ?', [$invoice])
            ->first();

        if (! $transaksi) {
            return response()->json([
                'message' => "Pesanan dengan nomor \"{$invoice}\" tidak ditemukan. Periksa kembali nomor invoice Anda.",
            ], 404);
        }

        return response()->json([
            'order' => $this->formatOrderPayload($transaksi),
        ]);
    }

    /**
     * Memproses Guest Checkout dengan DP & Stock Reservation (Tanpa Tunai & Tanpa Blocker Waktu Ambil).
     */
    public function store(
        Request $request,
        ProductionLeadTimeService $leadTimeService,
        MidtransService $midtransService
    ) {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'metode_pengiriman' => ['required', 'in:ambil_toko,diantar'],
            // HANYA qris atau transfer untuk pemesanan online (tunai ditiadakan!)
            'metode_pembayaran' => ['required', 'in:qris,transfer'],
            // Alamat wajib HANYA jika memilih diantar kurir
            'alamat' => ['required_if:metode_pengiriman,diantar', 'nullable', 'string', 'min:10', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_roti_id' => ['required', 'integer', 'exists:produk_rotis,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:500'],
        ], [
            'nama.required' => 'Nama pemesan wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi untuk pengiriman invoice DP.',
            'metode_pengiriman.required' => 'Pilih metode penerimaan (Ambil di Toko atau Diantar Kurir).',
            'metode_pengiriman.in' => 'Metode penerimaan tidak valid.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran QRIS atau Transfer Bank.',
            'metode_pembayaran.in' => 'Pemesanan online hanya mendukung pembayaran QRIS atau Transfer Bank.',
            'alamat.required_if' => 'Alamat lengkap wajib diisi untuk metode pengantaran kurir.',
            'alamat.min' => 'Mohon isi alamat pengiriman lebih lengkap (minimal 10 karakter).',
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
        ]);

        $persenDp = PengaturanToko::persenDp();
        $batasMenit = PengaturanToko::batasBayarDpMenit();

        [$transaksi, $analisis] = DB::transaction(function () use ($validated, $leadTimeService, $persenDp, $batasMenit) {
            // 1. Kunci baris produk secara berurutan (anti race condition & anti deadlock)
            $produkIds = collect($validated['items'])
                ->pluck('produk_roti_id')
                ->unique()
                ->sort()
                ->values();

            ProdukRoti::whereIn('id', $produkIds)->lockForUpdate()->get();

            // 2. Analisis split stok & estimasi awal (tanpa memblokir waktu ambil dari pelanggan)
            $analisis = $leadTimeService->analyzeCart($validated['items']);

            // 3. Auto-Upsert Pelanggan berdasarkan nomor WhatsApp ternormalisasi (62...)
            $waNormalized = WhatsAppService::normalizePhone($validated['no_whatsapp']);
            $pelanggan = Pelanggan::updateOrCreate(
                ['no_whatsapp' => $waNormalized],
                array_filter([
                    'nama' => $validated['nama'],
                    'alamat' => $validated['metode_pengiriman'] === 'diantar' ? ($validated['alamat'] ?? null) : null,
                ], fn ($v) => $v !== null)
            );

            // 4. Hitung total item, total harga, DP, dan sisa tagihan
            $totalItem = 0;
            $totalHarga = 0;
            foreach ($analisis['rincian'] as $row) {
                $totalItem += $row['jumlah'];
                $totalHarga += ((float) $row['produk']->harga_jual * $row['jumlah']);
            }
            $nominalDp = round(($totalHarga * $persenDp) / 100, 0);
            $sisaTagihan = max(0, $totalHarga - $nominalDp);

            // 5. Generate Nomor Invoice unik & Kode Tracking 32 karakter acak
            $kodeTracking = Str::lower(Str::random(32));
            $nomorInvoice = 'WEB-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4));

            $transaksi = Transaksi::create([
                'nomor_invoice' => $nomorInvoice,
                'kode_tracking' => $kodeTracking,
                'user_id' => null, // Guest checkout tanpa login
                'pelanggan_id' => $pelanggan->id,
                'tipe_pesanan' => $validated['metode_pengiriman'] === 'diantar' ? 'kurir' : 'preorder',
                'metode_pengiriman' => $validated['metode_pengiriman'],
                'alamat_pengiriman' => $validated['metode_pengiriman'] === 'diantar' ? $validated['alamat'] : null,
                'status_pesanan' => 'menunggu_dp',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                // Estimasi awal dari sistem (nanti dikonfirmasi/diubah langsung oleh Kasir)
                'waktu_ambil' => $analisis['waktu_ambil_minimal'],
                'catatan' => $validated['catatan'] ?? null,
                'total_item' => $totalItem,
                'total_harga' => $totalHarga,
                'nominal_dp' => $nominalDp,
                'sisa_tagihan' => $sisaTagihan,
                'status_pembayaran' => 'belum_bayar',
                'nominal_bayar' => 0,
                'kembalian' => 0,
                'batas_bayar_dp' => now()->addMinutes($batasMenit),
            ]);

            // 6. Simpan detail item & reservasi (potong sementara) HANYA jumlah_dari_stok
            foreach ($analisis['rincian'] as $row) {
                $produk = $row['produk'];
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'produk_roti_id' => $produk->id,
                    'jumlah' => $row['jumlah'],
                    'harga_satuan' => $produk->harga_jual,
                    'subtotal' => (float) $produk->harga_jual * $row['jumlah'],
                    'jumlah_dari_stok' => $row['jumlah_dari_stok'],
                    'jumlah_perlu_dibuat' => $row['jumlah_perlu_dibuat'],
                ]);

                if ($row['jumlah_dari_stok'] > 0) {
                    $produk->decrement('stok_harian', $row['jumlah_dari_stok']);
                }
            }

            return [$transaksi->load('pelanggan'), $analisis];
        });

        // 7. Minta Dynamic QRIS ke Midtrans Core API di luar DB::transaction agar lock tidak tertahan
        if ($transaksi->metode_pembayaran === 'qris') {
            $qris = $midtransService->createQrisDpCharge($transaksi);
            if ($qris['success']) {
                $transaksi->update([
                    'qris_url' => $qris['qris_url'],
                    'qris_string' => $qris['qris_string'],
                    'midtrans_transaction_id' => $qris['midtrans_transaction_id'],
                ]);
            }
        }

        // 8. Pesan WA ke-1: Ringkasan Pesanan, Penerimaan, Cara Bayar DP & Batas Waktu
        $linkLacak = route('lacak.show', $transaksi->kode_tracking);
        $pesanWa = app(WhatsAppMessageFormatter::class)->tagihanDp($transaksi);
        $normalizedWa = WhatsAppService::normalizePhone((string) $transaksi->pelanggan->no_whatsapp);

        $waLog = WhatsappLog::create([
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => $normalizedWa,
            'jenis_pesan' => 'tagihan_dp',
            'isi_pesan' => $pesanWa,
            'status_kirim' => 'antrean',
            'jumlah_percobaan' => 0,
        ]);

        SendWhatsAppJob::dispatch($transaksi->id, $normalizedWa, 'tagihan_dp', $pesanWa, $waLog->id);

        // Mendukung baik form submit normal maupun fetch/AJAX dari Alpine.js
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'redirect_url' => $linkLacak,
                'kode_tracking' => $transaksi->kode_tracking,
            ], 201);
        }

        return redirect()->route('lacak.show', $transaksi->kode_tracking)
            ->with('success', 'Pesanan berhasil dibuat! Silakan selesaikan pembayaran DP sebelum batas waktu berakhir.');
    }

    /**
     * Halaman Publik Lacak & Bayar DP tanpa login (/lacak/{kode_tracking}).
     */
    public function track(string $kode_tracking): View
    {
        $transaksi = Transaksi::with(['pelanggan', 'detailTransaksis.produkRoti'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        $rekeningManual = (string) PengaturanToko::getValue('rekening_dp_manual', 'Hubungi kasir toko');

        return view('publik.lacak', compact('transaksi', 'rekeningManual'));
    }

    /**
     * Endpoint Polling Real-Time & Cek Manual (?force=1).
     * Memisahkan cooldown auto-poll (5 detik) vs manual force check (2 detik)
     * serta mengembalikan header no-store agar status selalu segar.
     */
    public function cekStatus(
        Request $request,
        string $kode_tracking,
        MidtransService $midtransService,
        OrderStatusService $orderStatusService
    ) {
        $transaksi = Transaksi::where('kode_tracking', $kode_tracking)->firstOrFail();

        $isForce = $request->boolean('force');
        $feedback = null;
        $midtransRawStatus = null;

        // 1. Cek aktif ke Midtrans selama status masih menunggu_dp, metode QRIS, dan Midtrans terkonfigurasi
        if ($transaksi->status_pesanan === 'menunggu_dp' && $transaksi->metode_pembayaran === 'qris' && $midtransService->isConfigured()) {
            $lockKey = $isForce
                ? "midtrans_force_lock.{$transaksi->id}"
                : "midtrans_auto_lock.{$transaksi->id}";
            $lockSeconds = $isForce ? 2 : 5;

            if (Cache::add($lockKey, true, now()->addSeconds($lockSeconds))) {
                $remote = $midtransService->fetchTransactionStatus($transaksi->nomor_invoice);

                if ($remote) {
                    $statusCode = (string) data_get($remote, 'status_code', '');
                    $remoteStatus = (string) data_get($remote, 'transaction_status', '');
                    $remoteAmount = (string) data_get($remote, 'gross_amount', '0');
                    $remoteTrxId = (string) data_get($remote, 'transaction_id', '');
                    $remoteFraud = (string) data_get($remote, 'fraud_status', 'accept');
                    $midtransRawStatus = $remoteStatus ?: "code_{$statusCode}";

                    if (in_array($remoteStatus, ['settlement', 'capture'], true) && $remoteFraud === 'accept') {
                        if ($midtransService->isAmountValid($transaksi, $remoteAmount)) {
                            $transaksi = $orderStatusService->confirmDpPaid(
                                $transaksi,
                                null,
                                $isForce ? 'manual_force_sync' : 'auto_sync_midtrans',
                                midtransTransactionId: $remoteTrxId
                            );
                            $feedback = 'Pembayaran berhasil terverifikasi!';
                        } else {
                            Log::warning('Midtrans settlement tetapi nominal tidak sama persis', [
                                'invoice' => $transaksi->nomor_invoice,
                                'expected' => $transaksi->nominal_dp,
                                'received' => $remoteAmount,
                            ]);
                            $feedback = 'Pembayaran terdeteksi, sedang menunggu penyesuaian nominal oleh kasir.';
                        }
                    } elseif (in_array($remoteStatus, ['expire', 'cancel', 'deny'], true)) {
                        $transaksi = $orderStatusService->updateStatus(
                            $transaksi,
                            'batal',
                            null,
                            'sync_midtrans_expired'
                        );
                        $feedback = 'Waktu pembayaran telah berakhir atau dibatalkan.';
                    } elseif ($statusCode === '404') {
                        if ($isForce) {
                            $feedback = 'Menunggu pembayaran masuk. Pastikan Anda sudah menyelesaikan transaksi di aplikasi pembayaran.';
                        }
                    } else {
                        if (! in_array($statusCode, ['200', '201', ''], true)) {
                            Log::warning('Midtrans status check mengembalikan kode tidak standar', [
                                'invoice' => $transaksi->nomor_invoice,
                                'status_code' => $statusCode,
                                'raw' => $remote,
                            ]);
                        }
                        if ($isForce) {
                            $feedback = "Status pembayaran saat ini masih menunggu ({$midtransRawStatus}). Coba lagi beberapa detik setelah transfer berhasil.";
                        }
                    }
                } elseif ($isForce) {
                    $feedback = 'Tidak dapat terhubung ke server pembayaran saat ini. Silakan coba lagi sebentar.';
                }
            } elseif ($isForce) {
                $feedback = 'Baru saja dicek. Mohon tunggu 2 detik lalu tekan lagi.';
            }
        } elseif ($isForce && $transaksi->status_pembayaran === 'menunggu_verifikasi_dp') {
            $feedback = 'Bukti transfer Anda sudah masuk dan sedang diverifikasi oleh kasir.';
        } elseif ($isForce && $transaksi->metode_pembayaran === 'transfer' && $transaksi->status_pesanan === 'menunggu_dp') {
            $feedback = 'Silakan transfer sesuai nominal DP lalu unggah screenshot bukti pembayaran.';
        }

        $transaksi->refresh();

        // Definisi tunggal "Sudah Bayar" yang konsisten di seluruh sistem
        $isPaid = in_array($transaksi->status_pembayaran, ['dp_lunas', 'lunas'], true)
            || in_array($transaksi->status_pesanan, ['masuk_antrean', 'diproses', 'siap_diambil', 'dikirim', 'selesai'], true);

        $isDiantar = ($transaksi->metode_pengiriman ?? 'ambil_toko') === 'diantar';
        $statusLabel = match ($transaksi->status_pesanan) {
            'menunggu_dp' => 'Menunggu Pembayaran DP',
            'masuk_antrean' => 'Masuk Antrean Dapur',
            'diproses' => $isDiantar ? 'Persiapan & Baking' : 'Sedang Dibuat',
            'siap_diambil' => 'Ready / Siap Diambil',
            'dikirim' => 'Sedang Diantar Kurir',
            'selesai' => 'Selesai',
            'batal' => 'Dibatalkan',
            default => ucfirst((string) $transaksi->status_pesanan),
        };

        $berhasilUrl = route('lacak.berhasil', $transaksi->kode_tracking);

        return response()->json([
            'status_pesanan' => $transaksi->status_pesanan,
            'status_label' => $statusLabel,
            'status_pembayaran' => $transaksi->status_pembayaran,
            'is_paid' => $isPaid,
            'is_cancelled' => $transaksi->status_pesanan === 'batal',
            'nominal_dp_formatted' => 'Rp '.number_format((float) $transaksi->nominal_dp, 0, ',', '.'),
            'dp_paid_at_formatted' => ($transaksi->dp_paid_at ?? $transaksi->updated_at ?? now())->format('d M Y, H:i').' WIB',
            'waktu_ambil_formatted' => $transaksi->waktu_ambil?->format('d M Y, H:i').' WIB',
            'info_operasional' => $transaksi->info_operasional,
            'feedback_message' => $feedback,
            'midtrans_status' => $midtransRawStatus,
            'redirect_url' => $isPaid ? $berhasilUrl : null,
            'berhasil_url' => $berhasilUrl,
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * Proxy Unduh Gambar QRIS PNG agar tombol "Simpan Gambar QRIS" bekerja mulus
     * tanpa terhalang aturan CORS browser (memudahkan upload QRIS ke DANA/e-Wallet).
     */
    public function downloadQris(string $kode_tracking)
    {
        $transaksi = Transaksi::where('kode_tracking', $kode_tracking)->firstOrFail();
        abort_if(empty($transaksi->qris_url) || $transaksi->status_pesanan !== 'menunggu_dp', 404);

        $response = Http::timeout(10)->get($transaksi->qris_url);
        abort_unless($response->successful(), 502, 'Gagal mengambil gambar QRIS.');

        return response($response->body(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="QRIS-DP-'.$transaksi->nomor_invoice.'.png"',
        ]);
    }

    /**
     * Halaman Khusus Pembayaran Berhasil & Struk Siap Cetak.
     * Dikunci ketat: tidak bisa dibuka sebelum DP terverifikasi lunas.
     */
    public function berhasil(string $kode_tracking)
    {
        $transaksi = Transaksi::with(['pelanggan', 'detailTransaksis.produkRoti'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        // Guard Ketat: tolak akses jika belum bayar DP
        if (! in_array($transaksi->status_pembayaran, ['dp_lunas', 'lunas'], true)) {
            return redirect()->route('lacak.show', $transaksi->kode_tracking)
                ->with('error', 'Pembayaran DP belum terverifikasi. Silakan selesaikan pembayaran terlebih dahulu.');
        }

        return view('publik.berhasil', compact('transaksi'));
    }

    /**
     * Memproses tombol "Batalkan Pembayaran" dari halaman QRIS / Pembayaran DP.
     * - Mengecek Midtrans terlebih dahulu (anti-bentrok jika pelanggan ternyata baru saja bayar).
     * - Menghanguskan QRIS di Midtrans & tetap menyimpan record transaksi berstatus batal.
     * - Memulihkan isi keranjang (Session + Flash untuk Alpine/LocalStorage) lalu kembali ke Landing Page.
     */
    public function batalkanPembayaran(
        Request $request,
        string $kode_tracking,
        MidtransService $midtransService,
        OrderStatusService $orderStatusService
    ) {
        $transaksi = Transaksi::with(['detailTransaksis.produkRoti', 'pelanggan'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        // 1. Jika status di DB sudah lunas/diproses, langsung arahkan ke halaman Berhasil
        if (in_array($transaksi->status_pembayaran, ['dp_lunas', 'lunas'], true)) {
            return redirect()->route('lacak.berhasil', $transaksi->kode_tracking)
                ->with('success', 'Pembayaran Anda ternyata sudah terverifikasi berhasil!');
        }

        // 2. Cek real-time ke Midtrans sebelum membatalkan (anti race-condition)
        if ($transaksi->status_pesanan === 'menunggu_dp' && $transaksi->metode_pembayaran === 'qris' && ! empty($transaksi->qris_url)) {
            $remote = $midtransService->fetchTransactionStatus($transaksi->nomor_invoice);
            $remoteStatus = (string) data_get($remote, 'transaction_status', '');
            $remoteAmount = (string) data_get($remote, 'gross_amount', '0');
            $remoteFraud = (string) data_get($remote, 'fraud_status', 'accept');

            if (
                in_array($remoteStatus, ['settlement', 'capture'], true)
                && $remoteFraud === 'accept'
                && $midtransService->isAmountValid($transaksi, $remoteAmount)
            ) {
                $orderStatusService->confirmDpPaid(
                    $transaksi,
                    null,
                    'cancel_guard_already_paid',
                    midtransTransactionId: (string) data_get($remote, 'transaction_id', '')
                );

                return redirect()->route('lacak.berhasil', $transaksi->kode_tracking)
                    ->with('success', 'Pembayaran QRIS Anda sudah masuk sebelum dibatalkan.');
            }

            // Hanguskan QRIS di server Midtrans agar tidak bisa discan lagi
            $midtransService->cancelTransaction($transaksi->nomor_invoice);
        }

        // 3. Tandai transaksi sebagai batal (record tetap tersimpan) & lepaskan reservasi stok
        if ($transaksi->status_pesanan === 'menunggu_dp') {
            $transaksi = $orderStatusService->cancelPaymentByCustomer($transaksi);
        }

        // 4. Bangun ulang isi keranjang dari detail transaksi (termasuk stok terbaru setelah dilepas)
        $restoredCart = [];
        foreach ($transaksi->detailTransaksis as $item) {
            $produk = ProdukRoti::find($item->produk_roti_id);
            if (! $produk || ! $produk->bisa_dipesan) {
                continue;
            }

            $restoredCart[] = [
                'id' => $produk->id,
                'produk_roti_id' => $produk->id,
                'nama_produk' => $produk->nama_produk,
                'harga_jual' => (float) $produk->harga_jual,
                'qty' => (int) $item->jumlah,
                'jumlah' => (int) $item->jumlah,
                'stok_harian' => (int) $produk->stok_harian,
                'estimasi_jam' => (int) $produk->estimasi_efektif_jam,
                'bisa_dibuat_po' => (bool) $produk->bisa_dibuat_po,
                'gambar_url' => $produk->gambar_url,
            ];
        }

        // Simpan ke PHP Session (jika Landing Page memakai Session Cart)
        session(['cart' => $restoredCart]);

        // Sekaligus kirim via Flash untuk Alpine.js / LocalStorage + data form pelanggan agar tidak ketik ulang
        return redirect()->to('/')
            ->with('restored_cart_items', $restoredCart)
            ->with('restored_customer', [
                'nama' => $transaksi->pelanggan->nama ?? '',
                'no_whatsapp' => $transaksi->pelanggan->no_whatsapp ?? '',
                'metode_pengiriman' => $transaksi->metode_pengiriman ?? 'ambil_toko',
                'alamat' => $transaksi->alamat_pengiriman ?? ($transaksi->pelanggan->alamat ?? ''),
                'catatan' => $transaksi->catatan ?? '',
            ])
            ->with('info', "Pembayaran untuk {$transaksi->nomor_invoice} dibatalkan (riwayat pesanan tetap tersimpan). Keranjang belanja Anda masih utuh—silakan ubah pesanan atau checkout kembali.");
    }

    /**
     * Fallback Manual: Pelanggan mengunggah foto bukti transfer DP.
     */
    public function uploadBuktiDp(Request $request, string $kode_tracking)
    {
        $transaksi = Transaksi::where('kode_tracking', $kode_tracking)->firstOrFail();

        if ($transaksi->status_pesanan !== 'menunggu_dp') {
            return back()->with('error', 'Pesanan ini tidak lagi berada pada status menunggu pembayaran DP.');
        }

        if ($transaksi->batas_bayar_dp && $transaksi->batas_bayar_dp->isPast()) {
            return back()->with('error', 'Maaf, batas waktu pembayaran DP telah berakhir.');
        }

        $validated = $request->validate([
            'bukti_dp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ], [
            'bukti_dp.required' => 'Silakan pilih foto/screenshot bukti transfer terlebih dahulu.',
            'bukti_dp.max' => 'Ukuran gambar bukti transfer maksimal 1 MB.',
        ]);

        $file = $request->file('bukti_dp');
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $base64 = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($file->getRealPath()));

        $transaksi->update([
            'bukti_dp'          => $base64,
            'status_pembayaran' => 'menunggu_verifikasi_dp',
            'batas_bayar_dp'    => now()->addHours(2),
        ]);

        return back()->with('success', 'Bukti transfer DP berhasil diunggah. Admin kami akan segera memverifikasi pembayaran Anda.');
    }

    /**
     * Bangun data kategori dan produk untuk halaman katalog.
     *
     * @return array{categories: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>}
     */
    private function buildCatalogPayload(): array
    {
        $cachedCatalog = Cache::remember('katalog_publik_v1', 60, function () {
            $dbCategories = Kategori::query()
                ->orderBy('id')
                ->get(['id', 'nama_kategori'])
                ->map(fn (Kategori $cat) => [
                    'id' => $cat->id,
                    'nama_kategori' => $cat->nama_kategori,
                ])
                ->all();

            $categories = array_merge([
                ['id' => 'all', 'nama_kategori' => 'Semua Menu'],
            ], $dbCategories);

            $products = ProdukRoti::query()
                ->with('kategori')
                ->orderBy('id')
                ->get()
                ->map(fn (ProdukRoti $product) => [
                    'id' => $product->id,
                    'kategori_id' => $product->kategori_id,
                    'kategori_nama' => $product->kategori?->nama_kategori ?? '-',
                    'nama_produk' => $product->nama_produk,
                    'deskripsi_singkat' => $product->deskripsi_singkat ?: Str::limit($product->deskripsi_lengkap ?? '', 90) ?: 'Roti segar dipanggang setiap hari.',
                    'deskripsi_lengkap' => $product->deskripsi_lengkap ?: $product->deskripsi_singkat ?: 'Dipanggang segar setiap pagi menggunakan bahan pilihan berkualitas.',
                    'harga_jual' => (float) $product->harga_jual,
                    'stok_harian' => (int) $product->stok_harian,
                    'is_tersedia' => (bool) $product->is_tersedia,
                    'is_featured' => (bool) $product->is_featured,
                    'estimasi_jam_buat' => $product->estimasi_jam_buat,
                    'estimasi_jam' => $product->estimasi_efektif_jam,
                    'bisa_dibuat_po' => (bool) $product->bisa_dibuat_po,
                    'status_ketersediaan' => $product->status_ketersediaan,
                    'bisa_dipesan' => $product->bisa_dipesan,
                    'gambar_url' => $product->gambar_url,
                    'gambar' => $product->gambar_url,
                    'image' => $product->gambar_url,
                    'alt' => $product->nama_produk,
                ])
                ->values()
                ->all();

            return [
                'categories' => $categories,
                'products' => $products,
            ];
        });

        return [
            'categories' => $cachedCatalog['categories'],
            'products' => $cachedCatalog['products'],
            'storeSettings' => [
                'jam_buka' => (string) PengaturanToko::getValue('jam_buka_toko', '07:00'),
                'jam_tutup' => (string) PengaturanToko::getValue('jam_tutup_toko', '21:00'),
                'estimasi_default_jam' => PengaturanToko::defaultEstimasiJam(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOrderPayload(Transaksi $transaksi): array
    {
        return [
            'id' => $transaksi->id,
            'nomor_invoice' => $transaksi->nomor_invoice,
            'pelanggan' => [
                'id' => $transaksi->pelanggan?->id,
                'nama' => $transaksi->pelanggan?->nama ?? '-',
                'no_whatsapp' => $transaksi->pelanggan?->no_whatsapp ?? '',
                'alamat' => $transaksi->alamat_pengiriman ?? $transaksi->pelanggan?->alamat ?? '',
            ],
            'tipe_pesanan' => $transaksi->tipe_pesanan,
            'status_pesanan' => $transaksi->status_pesanan,
            'metode_pembayaran' => $transaksi->metode_pembayaran,
            'waktu_ambil' => $transaksi->waktu_ambil?->format('Y-m-d H:i'),
            'alamat_pengiriman' => $transaksi->alamat_pengiriman,
            'total_item' => (int) $transaksi->total_item,
            'total_harga' => (float) $transaksi->total_harga,
            'nominal_bayar' => (float) $transaksi->nominal_bayar,
            'kembalian' => (float) $transaksi->kembalian,
            'created_at' => $transaksi->created_at?->format('Y-m-d H:i:s'),
            'items' => $transaksi->detailTransaksis->map(fn (DetailTransaksi $detail) => [
                'produk_roti_id' => $detail->produk_roti_id,
                'nama_produk' => $detail->produkRoti?->nama_produk ?? 'Produk',
                'jumlah' => (int) $detail->jumlah,
                'jumlah_dari_stok' => (int) $detail->jumlah_dari_stok,
                'jumlah_perlu_dibuat' => (int) $detail->jumlah_perlu_dibuat,
                'harga_satuan' => (float) $detail->harga_satuan,
                'subtotal' => (float) $detail->subtotal,
            ])->values()->all(),
            'whatsapp_logs' => $transaksi->whatsappLogs->map(fn (WhatsappLog $log) => [
                'id' => $log->id,
                'jenis_pesan' => $log->jenis_pesan,
                'tujuan_nomor' => $log->tujuan_nomor,
                'status_kirim' => $log->status_kirim,
                'jumlah_percobaan' => (int) $log->jumlah_percobaan,
                'sent_at' => ($log->sent_at ?? $log->created_at)?->format('Y-m-d H:i:s'),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function readBakeryStaticData(): array
    {
        $path = base_path('data/bakery.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
