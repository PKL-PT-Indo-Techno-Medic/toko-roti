<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    Dashboard Admin / Owner
                </h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Ringkasan omzet sah (BR-08), pesanan aktif, stok menipis, dan status notifikasi WhatsApp.
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#421b11] text-[#fff47b]">
                Role: Admin
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Omzet Sah Hari Ini</p>
                    <p class="mt-2 text-2xl font-bold text-[#421b11]">
                        Rp {{ number_format($stats['omzet_hari_ini'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $stats['transaksi_hari_ini'] }} transaksi sah (non-batal)
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Omzet Sah</p>
                    <p class="mt-2 text-2xl font-bold text-[#f85322]">
                        Rp {{ number_format($stats['total_omzet_sah'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $stats['transaksi_batal'] }} transaksi dibatalkan (dikecualikan)
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Pesanan Aktif</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ $stats['pesanan_aktif'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">
                        {{ $stats['total_pelanggan'] }} pelanggan tercatat
                    </p>
                </div>

                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Master Data &amp; Alert</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">
                        {{ $stats['total_produk'] }} <span class="text-sm font-normal text-gray-500">Produk / {{ $stats['total_kategori'] }} Kategori</span>
                    </p>
                    <p class="mt-1 text-xs {{ $stats['wa_gagal'] > 0 ? 'text-red-600 font-semibold' : 'text-emerald-600' }}">
                        <a href="{{ route('operasional.whatsapp-logs.index', ['status' => $stats['wa_gagal'] > 0 ? 'gagal' : null]) }}" class="hover:underline">
                            {{ $stats['wa_gagal'] }} log WhatsApp gagal
                        </a>
                        &bull; {{ $stats['total_user_aktif'] }} user aktif
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Recent Transactions -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Transaksi Terbaru</h3>
                        <span class="text-xs text-gray-500">8 terbaru</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium">Invoice</th>
                                    <th class="px-4 py-3 text-left font-medium">Pelanggan</th>
                                    <th class="px-4 py-3 text-left font-medium">Tipe / Bayar</th>
                                    <th class="px-4 py-3 text-right font-medium">Total</th>
                                    <th class="px-4 py-3 text-center font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($recentTransactions as $trx)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                            {{ $trx->nomor_invoice }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-700">
                                            <div>{{ $trx->pelanggan?->nama ?? '-' }}</div>
                                            <div class="text-xs text-gray-400">{{ $trx->user?->name ?? 'Web Mandiri' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                            <span class="capitalize">{{ $trx->tipe_pesanan }}</span>
                                            &bull;
                                            <span class="uppercase text-xs font-semibold">{{ $trx->metode_pembayaran }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                                            Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <x-order-status-badge :status="$trx->status_pesanan" />
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                            Belum ada transaksi tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Low Stock Alert -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900">Peringatan Stok Menipis</h3>
                        <span class="text-xs text-gray-500">Stok &le; 5</span>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @forelse ($stokMenipis as $produk)
                            <div class="px-6 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $produk->nama_produk }}</p>
                                    <p class="text-xs text-gray-500">{{ $produk->kategori?->nama_kategori ?? '-' }}</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $produk->stok_harian === 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $produk->stok_harian === 0 ? 'Habis' : 'Sisa '.$produk->stok_harian }}
                                </span>
                            </div>
                        @empty
                            <div class="px-6 py-8 text-center text-sm text-gray-500">
                                Semua stok produk masih aman (&gt; 5).
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
