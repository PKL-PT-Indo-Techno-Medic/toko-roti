<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $transaksi->nomor_invoice }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; margin: 0; padding: 16px; }
        .header { border-bottom: 2px solid #421b11; padding-bottom: 10px; margin-bottom: 12px; }
        .brand { font-size: 15px; font-weight: bold; color: #421b11; margin: 0; }
        .meta { font-size: 10px; color: #555; margin-top: 2px; }
        .box { background: #f8f8f8; padding: 8px 10px; border-radius: 4px; margin-bottom: 12px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 6px 4px; }
        th { text-align: left; font-size: 10px; color: #4b5563; }
        .right { text-align: right; }
        .center { text-align: center; }
        .totals td { border-bottom: none; padding: 3px 4px; }
        .grand { font-size: 13px; font-weight: bold; color: #f85322; border-top: 1px solid #d1d5db; padding-top: 6px; }
        .footer { margin-top: 18px; text-align: center; font-size: 10px; color: #6b7280; }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">Toko Roti Makmur Sejahtera Abadi</p>
        <p class="meta">Struk / Invoice: <strong>{{ $transaksi->nomor_invoice }}</strong> &bull; {{ $transaksi->created_at?->format('d/m/Y H:i') }}</p>
    </div>

    <div class="box">
        <div><strong>Pelanggan:</strong> {{ $transaksi->pelanggan?->nama ?? 'Pelanggan Umum' }} @if($transaksi->pelanggan?->no_whatsapp)(+{{ $transaksi->pelanggan->no_whatsapp }})@endif</div>
        <div><strong>Kasir / Sumber:</strong> {{ $transaksi->user?->name ?? 'Pemesanan Mandiri Web' }}</div>
        <div><strong>Tipe &amp; Status:</strong> {{ ucfirst($transaksi->tipe_pesanan) }} ({{ strtoupper(str_replace('_', ' ', $transaksi->status_pesanan)) }})</div>
        @if ($transaksi->waktu_ambil)
            <div><strong>Waktu Ambil:</strong> {{ $transaksi->waktu_ambil->format('d/m/Y H:i') }}</div>
        @elseif ($transaksi->alamat_pengiriman)
            <div><strong>Alamat:</strong> {{ $transaksi->alamat_pengiriman }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Menu Roti</th>
                <th class="center">Qty</th>
                <th class="right">Harga</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaksi->detailTransaksis as $detail)
                <tr>
                    <td>{{ $detail->produkRoti?->nama_produk ?? 'Produk' }}</td>
                    <td class="center">{{ $detail->jumlah }}</td>
                    <td class="right">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="right">Metode ({{ strtoupper($transaksi->metode_pembayaran) }}):</td>
            <td class="right" style="width: 110px;">Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right">Kembalian:</td>
            <td class="right">Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td class="right grand">Total Tagihan:</td>
            <td class="right grand">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="footer">
        Terima kasih telah berbelanja di Toko Roti Makmur Sejahtera Abadi.
    </div>
</body>
</html>
