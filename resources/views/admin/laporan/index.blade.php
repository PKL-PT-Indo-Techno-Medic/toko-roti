<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Laporan Penjualan &amp; Omzet</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Periode {{ \Illuminate\Support\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Illuminate\Support\Carbon::parse($endDate)->format('d/m/Y') }} (BR-08: transaksi batal dikecualikan dari omzet).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.laporan.export-pdf', request()->query()) }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#421b11] hover:bg-[#482113] text-white text-sm font-semibold transition-colors">
                    Ekspor PDF
                </a>
                <a href="{{ route('admin.laporan.export-excel', request()->query()) }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">
                    Ekspor Excel (.xlsx)
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Filter Form -->
            <form method="GET" action="{{ route('admin.laporan.index') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="start_date" class="block text-xs font-medium text-gray-500 mb-1">Dari Tanggal</label>
                    <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-medium text-gray-500 mb-1">Sampai Tanggal</label>
                    <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="status" class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select id="status" name="status" class="rounded-lg border-gray-300 text-sm">
                        <option value="">Semua Status</option>
                        <option value="diproses" @selected($status === 'diproses')>Diproses</option>
                        <option value="siap_diambil" @selected($status === 'siap_diambil')>Siap Diambil</option>
                        <option value="selesai" @selected($status === 'selesai')>Selesai</option>
                        <option value="batal" @selected($status === 'batal')>Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label for="metode" class="block text-xs font-medium text-gray-500 mb-1">Metode Bayar</label>
                    <select id="metode" name="metode" class="rounded-lg border-gray-300 text-sm">
                        <option value="">Semua Metode</option>
                        <option value="tunai" @selected($metode === 'tunai')>Tunai</option>
                        <option value="qris" @selected($metode === 'qris')>QRIS</option>
                        <option value="transfer" @selected($metode === 'transfer')>Transfer</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold">Terapkan Filter</button>
                <a href="{{ route('admin.laporan.index') }}" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-200">Reset</a>
            </form>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase text-gray-500">Total Omzet Sah</p>
                    <p class="mt-2 text-2xl font-bold text-[#f85322]">Rp {{ number_format($summary['total_omzet_sah'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $summary['jumlah_transaksi_sah'] }} transaksi sah &bull; {{ $summary['total_item_terjual'] }} item</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase text-gray-500">Pembayaran Tunai</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">Rp {{ number_format($summary['per_metode']['tunai'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Omzet sah via Tunai</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase text-gray-500">QRIS &amp; Transfer</p>
                    <p class="mt-2 text-2xl font-bold text-[#421b11]">
                        Rp {{ number_format($summary['per_metode']['qris'] + $summary['per_metode']['transfer'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                        QRIS: Rp {{ number_format($summary['per_metode']['qris'], 0, ',', '.') }} &bull; Transfer: Rp {{ number_format($summary['per_metode']['transfer'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                    <p class="text-xs font-medium uppercase text-gray-500">Transaksi Batal (Dikecualikan)</p>
                    <p class="mt-2 text-2xl font-bold text-red-600">{{ $summary['jumlah_batal'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">Nilai batal: Rp {{ number_format($summary['nominal_batal'], 0, ',', '.') }}</p>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">Invoice / Tanggal</th>
                                <th class="px-4 py-3 text-left font-medium">Pelanggan / Kasir</th>
                                <th class="px-4 py-3 text-left font-medium">Tipe / Bayar</th>
                                <th class="px-4 py-3 text-center font-medium">Item</th>
                                <th class="px-4 py-3 text-right font-medium">Total</th>
                                <th class="px-4 py-3 text-center font-medium">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($transaksis as $trx)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="{{ route('operasional.transaksi.show', $trx) }}" class="font-medium text-[#421b11] hover:underline">
                                            {{ $trx->nomor_invoice }}
                                        </a>
                                        <div class="text-xs text-gray-400">{{ $trx->created_at?->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-gray-900">{{ $trx->pelanggan?->nama ?? 'Pelanggan Umum' }}</div>
                                        <div class="text-xs text-gray-400">{{ $trx->user?->name ?? 'Web Mandiri' }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                        <span class="capitalize">{{ $trx->tipe_pesanan }}</span> &bull;
                                        <span class="uppercase text-xs font-semibold">{{ $trx->metode_pembayaran }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-700">{{ $trx->total_item }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                                        Rp {{ number_format($trx->total_harga, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <x-order-status-badge :status="$trx->status_pesanan" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">Tidak ada transaksi pada periode filter ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
