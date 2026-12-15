<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan {{ $startDate }} - {{ $endDate }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #421b11; }
        p.sub { margin: 0 0 12px; color: #555; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
        th { background-color: #421b11; color: #ffffff; font-size: 10px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary { margin: 10px 0; padding: 8px 10px; background: #f8f8f8; border: 1px solid #e5e7eb; }
        .summary span { display: inline-block; margin-right: 18px; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan — Toko Roti Makmur Sejahtera Abadi</h1>
    <p class="sub">
        Periode: {{ \Illuminate\Support\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Illuminate\Support\Carbon::parse($endDate)->format('d/m/Y') }}
        &bull; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
    </p>

    <div class="summary">
        <span><strong>Total Omzet Sah:</strong> Rp {{ number_format($summary['total_omzet_sah'], 0, ',', '.') }}</span>
        <span><strong>Transaksi Sah:</strong> {{ $summary['jumlah_transaksi_sah'] }}</span>
        <span><strong>Item Terjual:</strong> {{ $summary['total_item_terjual'] }}</span>
        <span><strong>Batal (Dikecualikan):</strong> {{ $summary['jumlah_batal'] }} (Rp {{ number_format($summary['nominal_batal'], 0, ',', '.') }})</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Kasir / Sumber</th>
                <th>Tipe</th>
                <th>Metode</th>
                <th class="text-center">Item</th>
                <th class="text-right">Total (Rp)</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksis as $trx)
                <tr>
                    <td>{{ $trx->nomor_invoice }}</td>
                    <td>{{ $trx->created_at?->format('d/m/Y H:i') }}</td>
                    <td>{{ $trx->pelanggan?->nama ?? 'Pelanggan Umum' }}</td>
                    <td>{{ $trx->user?->name ?? 'Web Mandiri' }}</td>
                    <td>{{ ucfirst($trx->tipe_pesanan) }}</td>
                    <td>{{ strtoupper($trx->metode_pembayaran) }}</td>
                    <td class="text-center">{{ $trx->total_item }}</td>
                    <td class="text-right">{{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                    <td class="text-center">{{ strtoupper(str_replace('_', ' ', $trx->status_pesanan)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
