<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
        h2, h3 { color: #1659A7; margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background-color: #f1f5f9; }
    </style>
</head>
<body>
    <h2>Laporan Penjualan - Toko Roti Makmur Sejahtera Abadi</h2>
    <p>Dicetak pada: {{ now()->format('d/m/Y H:i') }} | <strong>Total Omzet Tercatat (Non-Batal): Rp {{ number_format($omzetTercatat, 0, ',', '.') }}</strong></p>

    <h3>1. Ringkasan Transaksi</h3>
    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Tipe</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Total Item</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $trx)
                <tr>
                    <td>{{ $trx->nomor_invoice }}</td>
                    <td>{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $trx->pelanggan->nama ?? 'Umum' }}</td>
                    <td>{{ $trx->tipe_pesanan }}</td>
                    <td>{{ strtoupper($trx->metode_pembayaran) }}</td>
                    <td>{{ $trx->status_pesanan }}</td>
                    <td>{{ $trx->total_item }}</td>
                    <td>{{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>2. Ringkasan Item Terjual (Non-Batal)</h3>
    <table>
        <thead>
            <tr><th>Nama Produk</th><th>Jumlah Terjual</th><th>Subtotal (Rp)</th></tr>
        </thead>
        <tbody>
            @foreach($itemTerjual as $item)
                <tr>
                    <td>{{ $item->produkRoti->nama_produk ?? 'Produk Terhapus' }}</td>
                    <td>{{ $item->total_qty }}</td>
                    <td>{{ number_format($item->total_nilai, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>3. Sisa Stok Harian Saat Ini</h3>
    <table>
        <thead>
            <tr><th>Nama Produk</th><th>Sisa Stok</th><th>Status</th></tr>
        </thead>
        <tbody>
            @foreach($sisaStok as $s)
                <tr>
                    <td>{{ $s->nama_produk }}</td>
                    <td>{{ $s->stok_harian }}</td>
                    <td>{{ $s->is_tersedia ? 'Tersedia' : 'Nonaktif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>