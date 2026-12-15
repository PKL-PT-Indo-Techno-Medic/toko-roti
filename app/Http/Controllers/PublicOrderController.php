<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicCheckoutRequest;
use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use App\Services\TransaksiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
