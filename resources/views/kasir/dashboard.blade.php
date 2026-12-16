<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    Dashboard Operasional Kasir
                </h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Pantau antrean pesanan masuk, kesiapan pengambilan, dan sisa stok harian roti.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('operasional.pos.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
                    + Buka POS Kasir
                </a>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#421b11] text-[#fff47b]">
                    Role: Kasir
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Shift Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Perlu Diproses / Dipanggang</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['diproses'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">Pesanan berstatus diproses</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Siap Diambil</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $stats['siap_diambil'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">Menunggu pengambilan / kurir</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Selesai Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ $stats['selesai_hari_ini'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">Pesanan tuntas hari ini</p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Omzet Sah Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold text-[#421b11]">
                        Rp {{ number_format($stats['omzet_hari_ini'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Transaksi non-batal hari ini</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Active Order Queue -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Antrean Pesanan Aktif</h3>
                        <span class="text-xs text-gray-500">Diproses &amp; Siap Diambil</span>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($antreanPesanan as $trx)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('operasional.transaksi.show', $trx) }}" class="font-semibold text-gray-900 hover:text-[#f85322]">{{ $trx->nomor_invoice }}</a>
                                        <x-order-status-badge :status="$trx->status_pesanan" :metode="$trx->metode_pengiriman ?? 'ambil_toko'" />
                                        <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-700 capitalize">
                                            {{ $trx->tipe_pesanan }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-700">
                                        {{ $trx->pelanggan?->nama ?? '-' }}
                                        @if ($trx->pelanggan?->no_whatsapp)
                                            <span class="text-gray-400">&bull; +{{ $trx->pelanggan->no_whatsapp }}</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ $trx->detailTransaksis->map(fn ($d) => ($d->produkRoti?->nama_produk ?? 'Produk').' x'.$d->jumlah)->implode(', ') }}
                                    </p>
                                </div>
                                <div class="sm:text-right shrink-0">
                                    <p class="font-semibold text-[#f85322]">
                                        Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                                    </p>
                                    <p class="text-xs text-gray-500 uppercase">{{ $trx->metode_pembayaran }}</p>
                                    @if ($trx->waktu_ambil)
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            Ambil: {{ $trx->waktu_ambil->format('d/m H:i') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-sm text-gray-500">
                                Tidak ada pesanan dalam antrean saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Today's Stock Overview -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Ringkasan Stok Roti</h3>
                        <span class="text-xs text-gray-500">Terurut paling sedikit</span>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($stokProduk as $produk)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $produk->nama_produk }}</p>
                                    <p class="text-xs text-gray-500">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $produk->stok_harian === 0 ? 'bg-red-100 text-red-700' : ($produk->stok_harian <= 5 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    Stok: {{ $produk->stok_harian }}
                                </span>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-sm text-gray-500">
                                Belum ada data produk.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
