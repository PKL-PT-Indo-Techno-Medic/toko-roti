@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.kasir')
@section('title', 'Daftar Pesanan & Transaksi')
@section('heading', 'Daftar Pesanan & Transaksi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Daftar Pesanan &amp; Transaksi</h2>
            <p class="text-sm text-gray-500 mt-0.5">Pantau transaksi langsung, pre-order, pengiriman kurir, dan ubah status pesanan.</p>
        </div>
        <a href="{{ route('operasional.pos.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
            + Transaksi POS Baru
        </a>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="GET" action="{{ route('operasional.transaksi.index') }}" class="flex flex-wrap gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nomor invoice, nama pelanggan, atau WA..."
                    class="flex-1 min-w-[220px] rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <select name="status" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Status</option>
                    <option value="menunggu_dp" @selected($status === 'menunggu_dp')>Menunggu DP</option>
                    <option value="masuk_antrean" @selected($status === 'masuk_antrean')>Masuk Antrean</option>
                    <option value="diproses" @selected($status === 'diproses')>Diproses</option>
                    <option value="siap_diambil" @selected($status === 'siap_diambil')>Siap Diambil</option>
                    <option value="dikirim" @selected($status === 'dikirim')>Sedang Diantar</option>
                    <option value="selesai" @selected($status === 'selesai')>Selesai</option>
                    <option value="batal" @selected($status === 'batal')>Dibatalkan</option>
                </select>
                <select name="tipe" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Tipe</option>
                    <option value="langsung" @selected($tipe === 'langsung')>Langsung</option>
                    <option value="preorder" @selected($tipe === 'preorder')>Pre-order</option>
                    <option value="kurir" @selected($tipe === 'kurir')>Kurir</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Filter</button>
                @if ($search !== '' || $status || $tipe)
                    <a href="{{ route('operasional.transaksi.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">Invoice</th>
                                <th class="px-4 py-3 text-left font-medium">Pelanggan / Kasir</th>
                                <th class="px-4 py-3 text-left font-medium">Tipe &amp; Bayar</th>
                                <th class="px-4 py-3 text-right font-medium">Total</th>
                                <th class="px-4 py-3 text-center font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($transaksis as $trx)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                        <div>{{ $trx->nomor_invoice }}</div>
                                        <div class="text-xs text-gray-400">{{ $trx->created_at?->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        <div>{{ $trx->pelanggan?->nama ?? 'Pelanggan Umum' }}</div>
                                        <div class="text-xs text-gray-400">
                                            {{ $trx->user?->name ?? 'Web Mandiri' }}
                                        </div>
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
                                        <x-order-status-badge :status="$trx->status_pesanan" :metode="$trx->metode_pengiriman ?? 'ambil_toko'" />
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('operasional.transaksi.show', $trx) }}" class="text-sm font-medium text-[#f85322] hover:underline">
                                            Detail / Proses
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi ditemukan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $transaksis->links() }}
</div>
@endsection
