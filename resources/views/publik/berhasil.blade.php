<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Berhasil - {{ $transaksi->nomor_invoice }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, sans-serif; color: #333333; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .print-card { border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8 px-4">
<div class="max-w-xl mx-auto space-y-5">

    <!-- Banner Keberhasilan -->
    <div class="no-print bg-[#2F8F64] text-white p-6 rounded-2xl shadow-sm text-center space-y-2">
        <div class="w-12 h-12 mx-auto rounded-full bg-white/20 flex items-center justify-center text-2xl font-bold">&#10003;</div>
        <h1 class="text-xl font-bold">Pembayaran DP Berhasil!</h1>
        <p class="text-xs text-green-100">
            Pesanan Anda telah masuk ke sistem kami dan konfirmasi telah dikirim ke WhatsApp Anda.
        </p>
    </div>

    <!-- Kartu Struk / Detail Transaksi Siap Cetak -->
    <div class="print-card bg-white p-6 rounded-2xl border shadow-sm space-y-5 text-sm">
        <div class="text-center border-b pb-4">
            <h2 class="font-bold text-lg text-[#1659A7]">TOKO ROTI MAKMUR SEJAHTERA ABADI</h2>
            <p class="text-xs text-gray-500">Bukti Pembayaran &amp; Detail Pesanan Resmi</p>
            <div class="mt-2 inline-block px-3 py-1 rounded-full bg-[#2F8F64]/15 text-[#2F8F64] text-xs font-bold uppercase">
                {{ $transaksi->status_pembayaran === 'lunas' ? 'LUNAS' : 'DP TERVERIFIKASI LUNAS' }}
            </div>
        </div>

        <div class="grid grid-cols-2 gap-y-2 text-xs">
            <div class="text-gray-500">Nomor Invoice</div>
            <div class="text-right font-bold text-[#1659A7]">{{ $transaksi->nomor_invoice }}</div>

            @if($transaksi->midtrans_transaction_id)
                <div class="text-gray-500">ID Referensi Pembayaran</div>
                <div class="text-right font-mono text-[11px]">{{ $transaksi->midtrans_transaction_id }}</div>
            @endif

            <div class="text-gray-500">Waktu Verifikasi DP</div>
            <div class="text-right">{{ ($transaksi->dp_paid_at ?? $transaksi->updated_at)->format('d M Y, H:i') }} WIB</div>

            <div class="text-gray-500">Nama Pelanggan</div>
            <div class="text-right font-medium">{{ $transaksi->pelanggan->nama ?? '-' }}</div>

            <div class="text-gray-500">Nomor WhatsApp</div>
            <div class="text-right">{{ $transaksi->pelanggan->no_whatsapp ?? '-' }}</div>

            <div class="text-gray-500">Metode Penerimaan</div>
            <div class="text-right font-medium">
                {{ $transaksi->metode_pengiriman === 'diantar' ? 'Diantar Kurir' : 'Ambil Sendiri di Toko' }}
            </div>

            @if($transaksi->metode_pengiriman === 'diantar' && $transaksi->alamat_pengiriman)
                <div class="text-gray-500">Alamat Pengantaran</div>
                <div class="text-right">{{ $transaksi->alamat_pengiriman }}</div>
            @endif

            <div class="text-gray-500">Status Pesanan Saat Ini</div>
            <div class="text-right">
                <x-status-badge :status="$transaksi->status_pesanan" :metode="$transaksi->metode_pengiriman ?? 'ambil_toko'" />
            </div>

            <div class="text-gray-500">Estimasi Siap / Ambil</div>
            <div class="text-right font-semibold text-[#1659A7]">
                {{ $transaksi->waktu_ambil ? $transaksi->waktu_ambil->format('d M Y, H:i').' WIB' : 'Dikonfirmasi kasir via WA' }}
            </div>
        </div>

        <div class="border-t pt-4">
            <table class="w-full text-xs">
                <thead class="text-gray-500 border-b">
                    <tr>
                        <th class="py-2 text-left">Item Roti</th>
                        <th class="py-2 text-center">Qty</th>
                        <th class="py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($transaksi->detailTransaksis as $item)
                        <tr>
                            <td class="py-2 font-medium">{{ $item->produkRoti->nama_produk ?? 'Produk' }}</td>
                            <td class="py-2 text-center">{{ $item->jumlah }}</td>
                            <td class="py-2 text-right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="border-t pt-3 space-y-1.5 text-xs">
            <div class="flex justify-between">
                <span class="text-gray-500">Total Pesanan</span>
                <span class="font-semibold">Rp {{ number_format((float) $transaksi->total_harga, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-[#2F8F64] font-semibold">
                <span>DP Telah Dibayar ({{ strtoupper($transaksi->metode_pembayaran) }})</span>
                <span>Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-sm font-bold border-t pt-2 text-[#1659A7]">
                <span>Sisa Pelunasan Saat Serah Terima</span>
                <span>Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }}</span>
            </div>
        </div>

        <p class="text-[11px] text-center text-gray-400 border-t pt-3">
            Simpan atau cetak bukti ini sebagai acuan saat pengambilan/pengantaran roti.
        </p>
    </div>

    <!-- Tombol Aksi Cetak & Pantau Progres -->
    <div class="no-print flex flex-wrap gap-3">
        <button type="button" onclick="window.print()"
                class="flex-1 py-3 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl font-semibold text-sm">
            Cetak / Simpan PDF Bukti Transaksi
        </button>
        <a href="{{ route('lacak.show', $transaksi->kode_tracking) }}"
           class="px-5 py-3 bg-gray-200/80 hover:bg-gray-200 text-[#333333] rounded-xl font-semibold text-sm text-center">
            Pantau Status Dapur
        </a>
    </div>
</div>
</body>
</html>
