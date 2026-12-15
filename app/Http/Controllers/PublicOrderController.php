<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicCheckoutRequest;
use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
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
                'recentInvoiceCodes' => $recentInvoiceCodes,
                'checkoutUrl' => route('public.checkout'),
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

        $requestedItems = collect($validated['items'])
            ->mapWithKeys(fn (array $item) => [(int) $item['produk_roti_id'] => (int) $item['jumlah']])
            ->sortKeys();

        $result = DB::transaction(function () use ($validated, $requestedItems) {
            $products = ProdukRoti::query()
                ->whereIn('id', $requestedItems->keys()->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalItem = 0;
            $totalHarga = 0.0;
            $lineItems = [];

            foreach ($requestedItems as $produkId => $qty) {
                $produk = $products->get($produkId);

                if (! $produk || ! $produk->is_tersedia || $produk->stok_harian < $qty) {
                    $sisa = $produk ? max(0, (int) $produk->stok_harian) : 0;
                    $nama = $produk ? $produk->nama_produk : 'Produk';

                    throw ValidationException::withMessages([
                        'items' => "Rollback Transaksi: Stok \"{$nama}\" tidak mencukupi (tersisa {$sisa}). Kurangi jumlah atau hapus item.",
                    ]);
                }

                $hargaSatuan = (float) $produk->harga_jual;
                $subtotal = $hargaSatuan * $qty;

                $totalItem += $qty;
                $totalHarga += $subtotal;

                $lineItems[] = [
                    'produk' => $produk,
                    'jumlah' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal' => $subtotal,
                ];
            }

            $metode = $validated['metode_pembayaran'];
            if ($metode === 'tunai') {
                $nominalBayar = (float) ($validated['nominal_bayar'] ?? 0);
                if ($nominalBayar < $totalHarga) {
                    throw ValidationException::withMessages([
                        'nominal_bayar' => 'Nominal bayar tunai minimal Rp '.number_format($totalHarga, 0, ',', '.').'.',
                    ]);
                }
                $kembalian = $nominalBayar - $totalHarga;
            } else {
                $nominalBayar = $totalHarga;
                $kembalian = 0.0;
            }

            $pelanggan = Pelanggan::query()->firstOrNew([
                'no_whatsapp' => $validated['no_whatsapp'],
            ]);
            $pelanggan->nama = trim($validated['nama']);
            if ($validated['tipe_pesanan'] === 'kurir') {
                $pelanggan->alamat = trim((string) $validated['alamat']);
            }
            $pelanggan->save();

            $invoiceNo = $this->generateUniqueInvoiceNumber();
            $waktuAmbil = $validated['tipe_pesanan'] === 'preorder'
                ? Carbon::parse($validated['waktu_ambil'])
                : null;
            $alamatPengiriman = $validated['tipe_pesanan'] === 'kurir'
                ? trim((string) $validated['alamat'])
                : null;

            $transaksi = Transaksi::create([
                'nomor_invoice' => $invoiceNo,
                'user_id' => null,
                'pelanggan_id' => $pelanggan->id,
                'tipe_pesanan' => $validated['tipe_pesanan'],
                'status_pesanan' => 'diproses',
                'metode_pembayaran' => $metode,
                'waktu_ambil' => $waktuAmbil,
                'alamat_pengiriman' => $alamatPengiriman,
                'total_item' => $totalItem,
                'total_harga' => $totalHarga,
                'nominal_bayar' => $nominalBayar,
                'kembalian' => $kembalian,
            ]);

            foreach ($lineItems as $line) {
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->id,
                    'produk_roti_id' => $line['produk']->id,
                    'jumlah' => $line['jumlah'],
                    'harga_satuan' => $line['harga_satuan'],
                    'subtotal' => $line['subtotal'],
                ]);

                $line['produk']->decrement('stok_harian', $line['jumlah']);
            }

            $pesanStruk = $this->buildReceiptMessage($transaksi, $pelanggan->nama, $lineItems);

            $waLog = WhatsappLog::create([
                'transaksi_id' => $transaksi->id,
                'tujuan_nomor' => $pelanggan->no_whatsapp,
                'jenis_pesan' => 'struk_pembelian',
                'isi_pesan' => $pesanStruk,
                'status_kirim' => 'antrean',
                'jumlah_percobaan' => 0,
            ]);

            SendWhatsAppJob::dispatch(
                $transaksi->id,
                $pelanggan->no_whatsapp,
                'struk_pembelian',
                $pesanStruk,
                $waLog->id
            )->afterCommit();

            $transaksi->load(['pelanggan', 'detailTransaksis.produkRoti', 'whatsappLogs']);

            $updatedStocks = ProdukRoti::query()
                ->whereIn('id', $requestedItems->keys()->all())
                ->get(['id', 'stok_harian', 'is_tersedia'])
                ->map(fn (ProdukRoti $p) => [
                    'id' => $p->id,
                    'stok_harian' => (int) $p->stok_harian,
                    'is_tersedia' => (bool) $p->is_tersedia,
                ])
                ->values()
                ->all();

            return [
                'order' => $this->formatOrderPayload($transaksi),
                'stocks' => $updatedStocks,
            ];
        });

        return response()->json([
            'message' => "Pesanan {$result['order']['nomor_invoice']} berhasil dicatat!",
            'order' => $result['order'],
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
                'image' => $product->gambar_url,
                'alt' => $product->nama_produk,
            ])
            ->values()
            ->all();

        return [
            'categories' => $categories,
            'products' => $products,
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

    private function generateUniqueInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $latest = Transaksi::query()
            ->where('nomor_invoice', 'like', $prefix.'%')
            ->orderByDesc('nomor_invoice')
            ->value('nomor_invoice');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (Transaksi::query()->where('nomor_invoice', $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  array<int, array{produk: ProdukRoti, jumlah: int, harga_satuan: float, subtotal: float}>  $lineItems
     */
    private function buildReceiptMessage(Transaksi $transaksi, string $namaPelanggan, array $lineItems): string
    {
        $lines = [
            'STRUK PESANAN TOKO ROTI MAKMUR SEJAHTERA ABADI',
            "Invoice: {$transaksi->nomor_invoice}",
            "Pelanggan: {$namaPelanggan}",
            'Pesanan:',
        ];

        foreach ($lineItems as $line) {
            $subtotalFmt = number_format($line['subtotal'], 0, ',', '.');
            $lines[] = "- {$line['produk']->nama_produk} x{$line['jumlah']} (Rp {$subtotalFmt})";
        }

        $totalFmt = number_format((float) $transaksi->total_harga, 0, ',', '.');
        $lines[] = "Total: Rp {$totalFmt} (".strtoupper($transaksi->metode_pembayaran).')';

        if ($transaksi->tipe_pesanan === 'preorder' && $transaksi->waktu_ambil) {
            $lines[] = 'Ambil di Toko: '.$transaksi->waktu_ambil->format('d/m/Y H:i');
        } elseif ($transaksi->alamat_pengiriman) {
            $lines[] = 'Alamat Kurir: '.$transaksi->alamat_pengiriman;
        }

        return implode("\n", $lines);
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
