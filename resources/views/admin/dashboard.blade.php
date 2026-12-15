@extends('layouts.admin')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin (F.2)')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white p-5 rounded-xl border shadow-sm">
        <p class="text-sm text-gray-500">Transaksi Hari Ini (Non-Batal)</p>
        <p class="text-3xl font-bold text-[#1659A7] mt-1">{{ $jumlahTransaksiHariIni }}</p>
    </div>
    <div class="bg-white p-5 rounded-xl border shadow-sm">
        <p class="text-sm text-gray-500">Item Terjual Hari Ini</p>
        <p class="text-3xl font-bold text-[#2F8F64] mt-1">{{ $itemTerjualHariIni }}</p>
    </div>
    <div class="bg-white p-5 rounded-xl border shadow-sm">
        <p class="text-sm text-gray-500">Total Sisa Stok Tersedia</p>
        <p class="text-3xl font-bold text-[#6B4EB5] mt-1">{{ $totalStokTersedia }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pesanan Terbaru -->
    <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b flex justify-between items-center">
            <h3 class="font-semibold">Daftar Pesanan Terbaru</h3>
            <a href="{{ route('admin.laporan.index') }}" class="text-xs text-[#1659A7] hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($pesananTerbaru as $trx)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $trx->nomor_invoice }}</td>
                            <td class="px-4 py-3">{{ $trx->pelanggan->nama ?? 'Umum' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium
                                    {{ $trx->status_pesanan === 'selesai' ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : ($trx->status_pesanan === 'batal' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-[#1659A7]') }}">
                                    {{ $trx->status_pesanan }}
                                </span>
                            </td>
                            <td class="px-4 py-3">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.laporan.show', $trx) }}" class="text-[#1659A7] hover:underline text-xs font-medium">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ringkasan Stok Kritis -->
    <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b flex justify-between items-center">
            <h3 class="font-semibold">Ringkasan Stok Kritis</h3>
            <a href="{{ route('admin.stok.index') }}" class="text-xs px-3 py-1.5 bg-[#1659A7] text-white rounded-lg">Atur Stok</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Ketersediaan</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($ringkasanStok as $produk)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $produk->nama_produk }}</td>
                            <td class="px-4 py-3 {{ $produk->stok_harian <= 5 ? 'text-red-600 font-bold' : '' }}">{{ $produk->stok_harian }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs {{ $produk->is_tersedia && $produk->stok_harian > 0 ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : 'bg-red-100 text-red-700' }}">
                                    {{ $produk->is_tersedia && $produk->stok_harian > 0 ? 'Tersedia' : 'Habis / Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection