@extends('layouts.admin')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')

@section('content')
<!-- Bar Salam & Aksi Cepat -->
<div class="flex flex-wrap items-center justify-between gap-4">
    <div>
        <p class="text-xs text-[#8D6E5F]">Selamat datang kembali, {{ auth()->user()->name }}</p>
        <div class="flex flex-wrap items-center gap-2.5 mt-0.5">
            <h1 class="text-lg font-bold text-[#290F0A] tracking-tight">TOKO ROTI MAKMUR SEJAHTERA ABADI</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-[#F7ECE1] text-[#6B3318] text-[11px] font-semibold">
                Operasional Aktif
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('operasional.pos.create') }}"
           class="px-4 py-2 rounded-full bg-[#F85322] hover:bg-[#E14416] text-white text-xs sm:text-sm font-semibold transition-colors">
            + Buka POS Kasir
        </a>
        <a href="{{ route('admin.pesanan.index') }}"
           class="px-4 py-2 rounded-full bg-[#421B11] hover:bg-[#5C2A16] text-[#FFF3E7] text-xs sm:text-sm font-semibold transition-colors">
            Kelola Pesanan &rarr;
        </a>
    </div>
</div>

<!-- Kartu Ringkasan KPI -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-2xl border border-[#EFE4D8]">
        <p class="text-xs font-medium text-[#8D6E5F]">Transaksi Hari Ini (Non-Batal)</p>
        <p class="text-3xl font-bold text-[#421B11] mt-2">{{ $jumlahTransaksiHariIni }}</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#EFE4D8]">
        <p class="text-xs font-medium text-[#8D6E5F]">Item Terjual Hari Ini</p>
        <p class="text-3xl font-bold text-[#2F8F64] mt-2">{{ $itemTerjualHariIni }}</p>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-[#EFE4D8]">
        <p class="text-xs font-medium text-[#8D6E5F]">Total Sisa Stok Tersedia</p>
        <p class="text-3xl font-bold text-[#6B3318] mt-2">{{ $totalStokTersedia }}</p>
    </div>
    <a href="{{ route('admin.pesanan.index', ['status' => 'diproses']) }}"
       class="block bg-white p-5 rounded-2xl border border-[#EFE4D8] hover:border-[#C9A27E] transition-colors">
        <p class="text-xs font-medium text-[#8D6E5F]">Pesanan Perlu Diproses</p>
        <p class="text-3xl font-bold text-[#F85322] mt-2">{{ $pesananPerluDiproses }}</p>
        <p class="text-xs text-[#8D6E5F] mt-1">{{ $pesananSiapDiambil }} siap diambil &rarr;</p>
    </a>
</div>

<!-- Tabel Ringkasan Terbaru -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pesanan Terbaru -->
    <div class="bg-white rounded-2xl border border-[#EFE4D8] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#F2E9E0] flex justify-between items-center">
            <h3 class="font-semibold text-[#290F0A]">Daftar Pesanan Terbaru</h3>
            <a href="{{ route('admin.pesanan.index') }}" class="text-xs font-semibold text-[#6B3318] hover:underline">Lihat Semua &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF7F4] text-xs uppercase text-[#8D6E5F]">
                    <tr>
                        <th class="px-4 py-3">Invoice</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2E9E0]">
                    @forelse($pesananTerbaru as $trx)
                        <tr class="hover:bg-[#FAF7F4]/60 transition-colors">
                            <td class="px-4 py-3 font-medium text-[#290F0A]">{{ $trx->nomor_invoice }}</td>
                            <td class="px-4 py-3 text-[#545454]">{{ $trx->pelanggan->nama ?? 'Umum' }}</td>
                            <td class="px-4 py-3">
                                <x-status-badge :status="$trx->status_pesanan" :metode="$trx->metode_pengiriman ?? 'ambil_toko'" />
                            </td>
                            <td class="px-4 py-3 font-medium">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.laporan.show', $trx) }}" class="text-[#6B3318] hover:underline text-xs font-semibold">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-[#8D6E5F]">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ringkasan Stok Kritis -->
    <div class="bg-white rounded-2xl border border-[#EFE4D8] overflow-hidden">
        <div class="px-5 py-4 border-b border-[#F2E9E0] flex justify-between items-center">
            <h3 class="font-semibold text-[#290F0A]">Ringkasan Stok Kritis</h3>
            <a href="{{ route('admin.stok.index') }}" class="text-xs px-3.5 py-1.5 bg-[#421B11] hover:bg-[#5C2A16] text-[#FFF3E7] rounded-full font-medium transition-colors">Atur Stok</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#FAF7F4] text-xs uppercase text-[#8D6E5F]">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Ketersediaan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F2E9E0]">
                    @foreach($ringkasanStok as $produk)
                        <tr class="hover:bg-[#FAF7F4]/60 transition-colors">
                            <td class="px-4 py-3 font-medium text-[#290F0A]">{{ $produk->nama_produk }}</td>
                            <td class="px-4 py-3 {{ $produk->stok_harian <= 5 ? 'text-[#C62828] font-bold' : '' }}">{{ $produk->stok_harian }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $produk->is_tersedia && $produk->stok_harian > 0 ? 'bg-[#E7F6EF] text-[#2F8F64]' : 'bg-red-100 text-red-700' }}">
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
