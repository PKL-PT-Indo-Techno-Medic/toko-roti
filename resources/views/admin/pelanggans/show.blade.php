<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Detail Pelanggan: {{ $pelanggan->nama }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">WhatsApp: +{{ $pelanggan->no_whatsapp }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.pelanggans.edit', $pelanggan) }}" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Edit Data</a>
                <a href="{{ route('admin.pelanggans.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash-alerts />

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">Nama Pelanggan</p>
                    <p class="font-semibold text-gray-900 mt-1">{{ $pelanggan->nama }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Nomor WhatsApp</p>
                    <p class="font-semibold text-gray-900 mt-1">+{{ $pelanggan->no_whatsapp }}</p>
                </div>
                <div>
                    <p class="text-gray-500">Alamat Tersimpan</p>
                    <p class="font-medium text-gray-900 mt-1">{{ $pelanggan->alamat ?: '-' }}</p>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Riwayat Transaksi ({{ $pelanggan->transaksis->count() }})</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($pelanggan->transaksis as $trx)
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-gray-900">{{ $trx->nomor_invoice }}</span>
                                    <x-order-status-badge :status="$trx->status_pesanan" />
                                    <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-600 capitalize">{{ $trx->tipe_pesanan }}</span>
                                </div>
                                <p class="text-xs text-gray-500">
                                    {{ $trx->detailTransaksis->map(fn ($d) => ($d->produkRoti?->nama_produk ?? 'Produk').' x'.$d->jumlah)->implode(', ') }}
                                </p>
                                <p class="text-xs text-gray-400">{{ $trx->created_at?->format('d/m/Y H:i') }}</p>
                            </div>
                            <div class="sm:text-right">
                                <p class="font-semibold text-[#f85322]">Rp {{ number_format($trx->total_harga, 0, ',', '.') }}</p>
                                <p class="text-xs text-gray-500 uppercase">{{ $trx->metode_pembayaran }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-8 text-center text-sm text-gray-500">Belum ada riwayat transaksi.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
