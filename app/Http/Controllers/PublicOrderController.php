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
use App\Services\ProductionLeadTimeService;
use App\Services\TransaksiService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $recentInvoiceCodes = Transaksi::query()
            ->latest('id')
            ->limit(3)
            ->pluck('nomor_invoice')
            ->values()
            ->all();

        return view('welcome', [
            'bakery' => $bakery,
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
     * Memproses Guest Checkout dengan DP & Stock Reservation.
     */
    public function store(
        Request $request,
        ProductionLeadTimeService $leadTimeService,
        MidtransService $midtransService
    ) {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_whatsapp' => ['required', 'string', 'min:9', 'max:25'],
            'waktu_ambil' => ['required', 'date'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['nullable', 'in:qris,transfer,tunai'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_roti_id' => ['required', 'integer', 'exists:produk_rotis,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:500'],
        ], [
            'nama.required' => 'Nama pemesan wajib diisi.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi untuk pengiriman invoice DP.',
            'waktu_ambil.required' => 'Waktu pengambilan pesanan wajib ditentukan.',
            'items.required' => 'Keranjang belanja tidak boleh kosong.',
        ]);

        $persenDp = PengaturanToko::persenDp();
        $batasMenit = PengaturanToko::batasBayarDpMenit();

        $transaksi = DB::transaction(function () use ($validated, $leadTimeService, $persenDp, $batasMenit) {
            // 1. Kunci baris produk secara berurutan (anti race condition & anti deadlock)
            $produkIds = collect($validated['items'])
                ->pluck('produk_roti_id')
                ->unique()
                ->sort()
                ->values();

            ProdukRoti::whereIn('id', $produkIds)->lockForUpdate()->get();

            // 2. Analisis split stok & batas waktu ambil (Masalah 1)
            $analisis = $leadTimeService->analyzeCart($validated['items']);
            $leadTimeService->validatePickupTime(
                Carbon::parse($validated['waktu_ambil']),
                $analisis['waktu_ambil_minimal'],
                $analisis['max_estimasi_jam']
            );

            // 3. Auto-Upsert Pelanggan berdasarkan nomor WhatsApp ternormalisasi (62...)
            $waNormalized = WhatsAppService::normalizePhone($validated['no_whatsapp']);
            $pelanggan = Pelanggan::updateOrCreate(
                ['no_whatsapp' => $waNormalized],
                array_filter([
                    'nama' => $validated['nama'],
                    'alamat' => $validated['alamat'] ?? null,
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
                'tipe_pesanan' => 'preorder',
                'status_pesanan' => 'menunggu_dp',
                'metode_pembayaran' => $validated['metode_pembayaran'] ?? 'qris',
                'waktu_ambil' => Carbon::parse($validated['waktu_ambil']),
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

            return $transaksi->load('pelanggan');
        });

        // 7. Minta Snap Token / Payment URL ke Midtrans di luar DB::transaction agar lock tidak tertahan
        $payment = $midtransService->createDpTransaction($transaksi);
        if ($payment['success']) {
            $transaksi->update([
                'snap_token' => $payment['snap_token'],
                'payment_url' => $payment['payment_url'],
            ]);
        }

        // 8. Pesan WA ke-1: Link Pembayaran DP & Batas Waktu
        $linkLacak = route('lacak.show', $transaksi->kode_tracking);
        $batasWib = $transaksi->batas_bayar_dp->format('d M Y, H:i').' WIB';
        $linkBayar = $transaksi->payment_url ?: $linkLacak;

        $pesanWa = "Halo {$transaksi->pelanggan->nama},\n"
            ."Terima kasih telah memesan di *Toko Roti Makmur Sejahtera Abadi*!\n\n"
            ."• Invoice: *{$transaksi->nomor_invoice}*\n"
            .'• Total Pesanan: Rp '.number_format((float) $transaksi->total_harga, 0, ',', '.')."\n"
            ."• *DP Wajib ({$persenDp}%): Rp ".number_format((float) $transaksi->nominal_dp, 0, ',', '.')."*\n"
            .'• Sisa saat ambil: Rp '.number_format((float) $transaksi->sisa_tagihan, 0, ',', '.')."\n"
            ."• Batas Bayar DP: *{$batasWib}*\n\n"
            ."Silakan selesaikan pembayaran DP di tautan berikut:\n{$linkBayar}\n\n"
            ."Halaman lacak pesanan:\n{$linkLacak}";

        $waLog = WhatsappLog::create([
            'transaksi_id' => $transaksi->id,
            'tujuan_nomor' => $transaksi->pelanggan->no_whatsapp,
            'jenis_pesan' => 'tagihan_dp',
            'isi_pesan' => $pesanWa,
            'status_kirim' => 'antrean',
            'jumlah_percobaan' => 0,
        ]);

        SendWhatsAppJob::dispatch(
            $transaksi->id,
            $transaksi->pelanggan->no_whatsapp,
            'tagihan_dp',
            $pesanWa,
            $waLog->id
        );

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
    public function track(string $kode_tracking, MidtransService $midtransService): View
    {
        $transaksi = Transaksi::with(['pelanggan', 'detailTransaksis.produkRoti'])
            ->where('kode_tracking', $kode_tracking)
            ->firstOrFail();

        $rekeningManual = (string) PengaturanToko::getValue('rekening_dp_manual', 'Hubungi kasir toko');
        $midtransClientKey = config('services.midtrans.client_key');
        $midtransSnapUrl = $midtransService->snapJsUrl();

        return view('publik.lacak', compact(
            'transaksi',
            'rekeningManual',
            'midtransClientKey',
            'midtransSnapUrl'
        ));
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
            'bukti_dp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'bukti_dp.required' => 'Silakan pilih foto/screenshot bukti transfer terlebih dahulu.',
            'bukti_dp.max' => 'Ukuran gambar bukti transfer maksimal 2 MB.',
        ]);

        $path = $request->file('bukti_dp')->store('bukti-dp', 'public');

        $transaksi->update([
            'bukti_dp' => $path,
            'status_pembayaran' => 'menunggu_verifikasi_dp',
            // Perpanjang sedikit waktu agar tidak ter-cancel cron saat Admin memeriksa bukti
            'batas_bayar_dp' => now()->addHours(2),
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
                'deskripsi_singkat' => $product->deskripsi_singkat ?? '',
                'deskripsi_lengkap' => $product->deskripsi_lengkap ?? ($product->deskripsi_singkat ?? ''),
                'harga_jual' => (float) $product->harga_jual,
                'stok_harian' => (int) $product->stok_harian,
                'is_tersedia' => (bool) $product->is_tersedia,
                'is_featured' => (bool) $product->is_featured,
                'estimasi_jam_buat' => $product->estimasi_jam_buat,
                'estimasi_jam' => $product->estimasi_efektif_jam,
                'bisa_dibuat_po' => (bool) $product->bisa_dibuat_po,
                'status_ketersediaan' => $product->status_ketersediaan,
                'bisa_dipesan' => $product->bisa_dipesan,
                'image' => $product->gambar_url,
                'alt' => $product->nama_produk,
            ])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'products' => $products,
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
