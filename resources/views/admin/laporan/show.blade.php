@extends('layouts.admin')
@section('title', 'Detail Transaksi')
@section('heading', 'Detail Transaksi: '.$transaksi->nomor_invoice)

@section('content')
<a href="{{ route('admin.laporan.index') }}" class="inline-block text-sm text-[#6B3318] hover:underline">&larr; Kembali ke Laporan</a>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm space-y-2 text-sm">
        <h3 class="font-semibold text-base mb-3">Informasi Transaksi</h3>
        <p><span class="text-gray-500">Nomor Invoice:</span> <strong>{{ $transaksi->nomor_invoice }}</strong></p>
        <p><span class="text-gray-500">Tanggal:</span> {{ $transaksi->created_at->format('d/m/Y H:i') }}</p>
        <p><span class="text-gray-500">Pelanggan:</span> {{ $transaksi->pelanggan->nama ?? 'Umum' }} ({{ $transaksi->pelanggan->no_whatsapp ?? '-' }})</p>
        <p><span class="text-gray-500">Alamat:</span> {{ $transaksi->pelanggan->alamat ?? '-' }}</p>
        <p><span class="text-gray-500">Tipe / Waktu Ambil:</span> {{ $transaksi->tipe_pesanan }} / {{ $transaksi->waktu_ambil?->format('d/m/Y H:i') ?? '-' }}</p>
        <p><span class="text-gray-500">Status Pesanan:</span> <x-status-badge :status="$transaksi->status_pesanan" /></p>
        <p><span class="text-gray-500">Pembayaran:</span> {{ strtoupper($transaksi->metode_pembayaran) }} — Bayar Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }}, Kembalian Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</p>
    </div>

    <div class="bg-white p-5 rounded-xl shadow-sm">
        <h3 class="font-semibold text-base mb-3">Rincian Item Roti</h3>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs text-gray-500">
                <tr>
                    <th class="px-3 py-2">Produk</th>
                    <th class="px-3 py-2">Qty</th>
                    <th class="px-3 py-2">Harga</th>
                    <th class="px-3 py-2">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @foreach($transaksi->detailTransaksis as $item)
                    <tr>
                        <td class="px-3 py-2">{{ $item->produkRoti->nama_produk ?? 'Produk Terhapus' }}</td>
                        <td class="px-3 py-2">{{ $item->jumlah }}</td>
                        <td class="px-3 py-2">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                        <td class="px-3 py-2">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="font-bold border-t border-[#F2E9E0]">
                    <td colspan="3" class="px-3 py-2 text-right">Total</td>
                    <td class="px-3 py-2">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-x-auto">
    <div class="px-5 py-4 border-b border-[#F2E9E0] font-semibold">Log Notifikasi WhatsApp</div>
    <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-xs text-gray-500">
            <tr>
                <th class="px-4 py-3">Jenis Pesan</th>
                <th class="px-4 py-3">Tujuan</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Percobaan</th>
                <th class="px-4 py-3">Waktu Terkirim</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#F2E9E0]">
            @forelse($transaksi->whatsappLogs as $log)
                <tr>
                    <td class="px-4 py-3">{{ $log->jenis_pesan }}</td>
                    <td class="px-4 py-3">{{ $log->tujuan_nomor }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $log->status_kirim === 'terkirim' ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : ($log->status_kirim === 'gagal' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800') }}">
                            {{ $log->status_kirim }}
                        </span>
                    </td>
                    <td class="px-4 py-3">{{ $log->jumlah_percobaan }}</td>
                    <td class="px-4 py-3 text-xs">{{ $log->sent_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td class="px-4 py-3">
                        @if($log->status_kirim === 'gagal')
                            <form method="POST" action="{{ route('admin.whatsapp.retry', $log) }}">
                                @csrf
                                <button class="px-3 py-1 bg-[#6B3318] hover:bg-[#421B11] text-white rounded text-xs">Kirim Ulang</button>
                            </form>
                        @else
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada log WhatsApp untuk transaksi ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection