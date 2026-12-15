@extends('layouts.admin')
@section('title', 'Laporan Penjualan')
@section('heading', 'Laporan & Riwayat Transaksi (F.9)')

@section('content')
<div class="bg-white p-5 rounded-xl border shadow-sm space-y-4">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice / Nama pelanggan" class="border rounded-lg px-3 py-2 md:col-span-2">
        <input type="date" name="start_date" value="{{ request('start_date') }}" class="border rounded-lg px-3 py-2">
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="border rounded-lg px-3 py-2">
        <select name="status_pesanan" class="border rounded-lg px-3 py-2">
            <option value="">Semua Status</option>
            @foreach(['diproses', 'siap_diambil', 'selesai', 'batal'] as $st)
                <option value="{{ $st }}" @selected(request('status_pesanan') === $st)>{{ $st }}</option>
            @endforeach
        </select>
        <select name="metode_pembayaran" class="border rounded-lg px-3 py-2">
            <option value="">Semua Metode</option>
            @foreach(['tunai', 'qris', 'transfer'] as $mt)
                <option value="{{ $mt }}" @selected(request('metode_pembayaran') === $mt)>{{ strtoupper($mt) }}</option>
            @endforeach
        </select>
        <select name="tipe_pesanan" class="border rounded-lg px-3 py-2">
            <option value="">Semua Tipe</option>
            @foreach(['langsung', 'preorder'] as $tp)
                <option value="{{ $tp }}" @selected(request('tipe_pesanan') === $tp)>{{ ucfirst($tp) }}</option>
            @endforeach
        </select>
        <div class="md:col-span-5 flex flex-wrap gap-2">
            <button type="submit" class="px-4 py-2 bg-[#1659A7] text-white rounded-lg font-medium">Terapkan Filter</button>
            <a href="{{ route('admin.laporan.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg">Reset</a>
            <a href="{{ route('admin.laporan.export.pdf', request()->query()) }}" class="px-4 py-2 bg-red-600 text-white rounded-lg font-medium">Export PDF</a>
            <a href="{{ route('admin.laporan.export.excel', request()->query()) }}" class="px-4 py-2 bg-[#2F8F64] text-white rounded-lg font-medium">Export Excel</a>
        </div>
    </form>

    <div class="pt-3 border-t flex flex-wrap items-center justify-between gap-4">
        <div class="flex gap-6 text-sm">
            <div>Total Transaksi Terfilter: <strong class="text-[#1659A7]">{{ $jumlahTransaksi }}</strong></div>
            <div>Omzet Tercatat (Non-Batal): <strong class="text-[#2F8F64]">Rp {{ number_format($omzetTercatat, 0, ',', '.') }}</strong></div>
        </div>
        <form method="POST" action="{{ route('admin.laporan.rekap-wa') }}">
            @csrf
            <button type="submit" class="px-4 py-2 bg-[#6B4EB5] text-white rounded-lg text-xs font-medium">
                Kirim Rekap Harian ke WA Owner Sekarang
            </button>
        </form>
    </div>
</div>

<div class="bg-white rounded-xl border shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
            <tr>
                <th class="px-4 py-3">Invoice</th>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3">Tipe & Metode</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Item</th>
                <th class="px-4 py-3">Total Harga</th>
                <th class="px-4 py-3">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($transaksis as $trx)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $trx->nomor_invoice }}</td>
                    <td class="px-4 py-3 text-xs text-gray-500">{{ $trx->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-3">
                        <div>{{ $trx->pelanggan->nama ?? 'Umum' }}</div>
                        <div class="text-xs text-gray-400">{{ $trx->pelanggan->no_whatsapp ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $trx->tipe_pesanan }} / {{ strtoupper($trx->metode_pembayaran) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded text-xs {{ $trx->status_pesanan === 'batal' ? 'bg-red-100 text-red-700' : 'bg-[#2F8F64]/15 text-[#2F8F64]' }}">
                            {{ $trx->status_pesanan }}
                        </span>
                    </td>
                    <td class="px-4 py-3">{{ $trx->total_item }}</td>
                    <td class="px-4 py-3 font-medium">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.laporan.show', $trx) }}" class="text-[#1659A7] hover:underline font-medium">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-6 text-center text-gray-400">Tidak ada data transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $transaksis->links() }}</div>
</div>
@endsection