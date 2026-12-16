<?php

namespace App\Services;

use App\Jobs\SendWhatsAppJob;
use App\Models\DetailTransaksi;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\WhatsappLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    public function __construct(
        private readonly ?ProductionLeadTimeService $leadTimeService = null,
    ) {}

    /**
     * Buat transaksi baru secara atomik dengan row-level lock stok & antrean struk WA.
     *
     * @param  array{
     *     user_id: int|null,
     *     nama: string|null,
     *     no_whatsapp: string|null,
     *     alamat: string|null,
     *     tipe_pesanan: string,
     *     status_pesanan?: string,
     *     metode_pembayaran: string,
     *     waktu_ambil: string|null,
     *     nominal_bayar: float|int|null,
     *     items: array<int, array{produk_roti_id: int|string, jumlah: int|string}>,
     *     use_lead_time?: bool
     * }  $input
     * @return array{transaksi: Transaksi, stocks: array<int, array<string, mixed>>}
     */
    public function createTransaction(array $input): array
    {
        $requestedItems = collect($input['items'])
            ->mapWithKeys(fn (array $item) => [(int) $item['produk_roti_id'] => (int) $item['jumlah']])
            ->sortKeys();

        $useLeadTime = (bool) ($input['use_lead_time'] ?? false);
        $leadTimeService = $this->leadTimeService ?? app(ProductionLeadTimeService::class);

        return DB::transaction(function () use ($input, $requestedItems, $useLeadTime, $leadTimeService) {
            // Kunci seluruh baris produk secara berurutan untuk mencegah deadlock
            $products = ProdukRoti::query()
                ->whereIn('id', $requestedItems->keys()->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalItem = 0;
            $totalHarga = 0.0;
            $lineItems = [];
            $tipePesanan = $input['tipe_pesanan'];

            if ($useLeadTime) {
                $itemsForAnalysis = $requestedItems
                    ->map(fn (int $qty, int $produkId) => [
                        'produk_roti_id' => $produkId,
                        'jumlah' => $qty,
                    ])
                    ->values()
                    ->all();

                $analisis = $leadTimeService->analyzeCart($itemsForAnalysis);

                if (! empty($input['waktu_ambil'])) {
                    $leadTimeService->validatePickupTime(
                        Carbon::parse($input['waktu_ambil']),
                        $analisis['waktu_ambil_minimal'],
                        $analisis['max_estimasi_jam']
                    );
                } elseif ($analisis['ada_yang_perlu_dibuat']) {
                    throw ValidationException::withMessages([
                        'waktu_ambil' => 'Pesanan mengandung roti yang perlu dibuat. Wajib menentukan waktu pengambilan.',
                    ]);
                }

                if ($analisis['ada_yang_perlu_dibuat']) {
                    $tipePesanan = 'preorder';
                }

                foreach ($analisis['rincian'] as $row) {
                    /** @var ProdukRoti $produk */
                    $produk = $products->get($row['produk']->id) ?? $row['produk'];
                    $qty = $row['jumlah'];
                    $hargaSatuan = (float) $produk->harga_jual;
                    $subtotal = $hargaSatuan * $qty;

                    $totalItem += $qty;
                    $totalHarga += $subtotal;

                    $lineItems[] = [
                        'produk' => $produk,
                        'jumlah' => $qty,
                        'jumlah_dari_stok' => $row['jumlah_dari_stok'],
                        'jumlah_perlu_dibuat' => $row['jumlah_perlu_dibuat'],
                        'harga_satuan' => $hargaSatuan,
                        'subtotal' => $subtotal,
                    ];
                }
            } else {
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
                        'jumlah_dari_stok' => $qty,
                        'jumlah_perlu_dibuat' => 0,
                        'harga_satuan' => $hargaSatuan,
                        'subtotal' => $subtotal,
                    ];
                }
            }

            $metode = $input['metode_pembayaran'];
            if ($metode === 'tunai') {
                $nominalBayar = (float) ($input['nominal_bayar'] ?? 0);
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

            $pelanggan = $this->resolveCustomer(
                $input['nama'] ?? null,
                $input['no_whatsapp'] ?? null,
                $tipePesanan,
                $input['alamat'] ?? null
            );

            $invoiceNo = $this->generateUniqueInvoiceNumber();
            $waktuAmbil = $tipePesanan === 'preorder' && ! empty($input['waktu_ambil'])
                ? Carbon::parse($input['waktu_ambil'])
                : null;
            $alamatPengiriman = $tipePesanan === 'kurir' && ! empty($input['alamat'])
                ? trim((string) $input['alamat'])
                : null;

            $transaksi = Transaksi::create([
                'nomor_invoice' => $invoiceNo,
                'user_id' => $input['user_id'] ?? null,
                'pelanggan_id' => $pelanggan?->id,
                'tipe_pesanan' => $tipePesanan,
                'status_pesanan' => $input['status_pesanan'] ?? 'diproses',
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
                    'jumlah_dari_stok' => $line['jumlah_dari_stok'],
                    'jumlah_perlu_dibuat' => $line['jumlah_perlu_dibuat'],
                ]);

                if ($line['jumlah_dari_stok'] > 0) {
                    $line['produk']->decrement('stok_harian', $line['jumlah_dari_stok']);
                }
            }

            if ($pelanggan && $pelanggan->no_whatsapp !== '') {
                $pesanStruk = $this->buildReceiptMessage($transaksi, $pelanggan->nama, $lineItems);
                $this->queueWhatsAppMessage($transaksi->id, $pelanggan->no_whatsapp, 'struk_pembelian', $pesanStruk);
            }

            $transaksi->load(['pelanggan', 'detailTransaksis.produkRoti', 'whatsappLogs']);

            $updatedStocks = ProdukRoti::query()
                ->whereIn('id', $requestedItems->keys()->all())
                ->get()
                ->map(fn (ProdukRoti $p) => [
                    'id' => $p->id,
                    'stok_harian' => (int) $p->stok_harian,
                    'is_tersedia' => (bool) $p->is_tersedia,
                    'bisa_dibuat_po' => (bool) $p->bisa_dibuat_po,
                    'estimasi_jam' => $p->estimasi_efektif_jam,
                    'status_ketersediaan' => $p->status_ketersediaan,
                    'bisa_dipesan' => $p->bisa_dipesan,
                ])
                ->values()
                ->all();

            return [
                'transaksi' => $transaksi,
                'stocks' => $updatedStocks,
            ];
        });
    }

    /**
     * Ubah status pesanan secara atomik (dengan notif WA siap ambil atau pemulihan stok saat batal).
     */
    public function updateStatus(Transaksi $transaksi, string $nextStatus): Transaksi
    {
        $allowedTransitions = [
            'diproses' => ['siap_diambil', 'selesai', 'batal'],
            'siap_diambil' => ['selesai', 'batal'],
            'selesai' => [],
            'batal' => [],
        ];

        return DB::transaction(function () use ($transaksi, $nextStatus, $allowedTransitions) {
            /** @var Transaksi $locked */
            $locked = Transaksi::query()
                ->with(['pelanggan', 'detailTransaksis'])
                ->lockForUpdate()
                ->findOrFail($transaksi->id);

            $current = $locked->status_pesanan;
            $allowed = $allowedTransitions[$current] ?? [];

            if (! in_array($nextStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status_pesanan' => "Status pesanan \"{$current}\" tidak dapat diubah menjadi \"{$nextStatus}\".",
                ]);
            }

            if ($nextStatus === 'batal') {
                $productIds = $locked->detailTransaksis
                    ->pluck('produk_roti_id')
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $products = ProdukRoti::withTrashed()
                    ->whereIn('id', $productIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($locked->detailTransaksis as $detail) {
                    $produk = $products->get($detail->produk_roti_id);
                    if (! $produk) {
                        continue;
                    }

                    $qtyKembali = ($detail->jumlah_dari_stok > 0 || $detail->jumlah_perlu_dibuat > 0)
                        ? $detail->jumlah_dari_stok
                        : $detail->jumlah;

                    if ($qtyKembali > 0) {
                        $produk->increment('stok_harian', $qtyKembali);
                    }
                }
            }

            $locked->status_pesanan = $nextStatus;
            $locked->save();

            if ($nextStatus === 'siap_diambil' && $locked->pelanggan && $locked->pelanggan->no_whatsapp !== '') {
                $pesan = "Halo {$locked->pelanggan->nama}, pesanan Anda ({$locked->nomor_invoice}) di Toko Roti Makmur Sejahtera Abadi sudah SIAP DIAMBIL. Terima kasih!";
                $this->queueWhatsAppMessage($locked->id, $locked->pelanggan->no_whatsapp, 'notif_siap_ambil', $pesan);
            }

            return $locked->fresh(['pelanggan', 'user', 'detailTransaksis.produkRoti', 'whatsappLogs']);
        });
    }

    private function resolveCustomer(?string $nama, ?string $noWhatsapp, string $tipePesanan, ?string $alamat): ?Pelanggan
    {
        $normalizedWa = $noWhatsapp ? WhatsAppService::normalizePhone($noWhatsapp) : '';
        $cleanName = $nama ? trim($nama) : '';

        if ($normalizedWa === '' && $cleanName === '') {
            return null;
        }

        if ($normalizedWa !== '') {
            $pelanggan = Pelanggan::query()->firstOrNew(['no_whatsapp' => $normalizedWa]);
            $pelanggan->nama = $cleanName !== '' ? $cleanName : ($pelanggan->nama ?: 'Pelanggan');
            if ($tipePesanan === 'kurir' && $alamat) {
                $pelanggan->alamat = trim($alamat);
            }
            $pelanggan->save();

            return $pelanggan;
        }

        return Pelanggan::create([
            'nama' => $cleanName,
            'no_whatsapp' => '',
            'alamat' => $tipePesanan === 'kurir' && $alamat ? trim($alamat) : null,
        ]);
    }

    private function queueWhatsAppMessage(int $transaksiId, string $tujuanNomor, string $jenisPesan, string $isiPesan): void
    {
        $waLog = WhatsappLog::create([
            'transaksi_id' => $transaksiId,
            'tujuan_nomor' => $tujuanNomor,
            'jenis_pesan' => $jenisPesan,
            'isi_pesan' => $isiPesan,
            'status_kirim' => 'antrean',
            'jumlah_percobaan' => 0,
        ]);

        SendWhatsAppJob::dispatch(
            $transaksiId,
            $tujuanNomor,
            $jenisPesan,
            $isiPesan,
            $waLog->id
        )->afterCommit();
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
}
