@extends(auth()->user()->role === 'admin' ? 'layouts.admin' : 'layouts.kasir')
@section('title', 'Monitoring Log WhatsApp')
@section('heading', 'Monitoring Log WhatsApp')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Monitoring Log WhatsApp</h2>
            <p class="text-sm text-gray-500 mt-0.5">Pantau antrean struk, notifikasi siap ambil, rekap harian, webhook masuk, dan kirim ulang pesan gagal.</p>
        </div>
        @if ($summary['gagal'] > 0)
            <form method="POST" action="{{ route('operasional.whatsapp-logs.retry-all') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
                    Kirim Ulang Semua Gagal ({{ $summary['gagal'] }})
                </button>
            </form>
        @endif
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <!-- Summary Counters -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Total Log</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ $summary['total'] }}</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Antrean</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['antrean'] }}</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Terkirim</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['terkirim'] }}</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                    <p class="text-xs font-medium uppercase text-gray-500">Gagal</p>
                    <p class="mt-1 text-2xl font-bold text-red-600">{{ $summary['gagal'] }}</p>
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="{{ route('operasional.whatsapp-logs.index') }}" class="flex flex-wrap gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nomor WhatsApp, invoice, atau isi pesan..."
                    class="flex-1 min-w-[220px] rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <select name="status" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Status</option>
                    <option value="antrean" @selected($status === 'antrean')>Antrean</option>
                    <option value="terkirim" @selected($status === 'terkirim')>Terkirim</option>
                    <option value="gagal" @selected($status === 'gagal')>Gagal</option>
                </select>
                <select name="jenis" class="rounded-lg border-gray-300 text-sm">
                    <option value="">Semua Jenis</option>
                    <option value="struk_pembelian" @selected($jenis === 'struk_pembelian')>Struk Pembelian</option>
                    <option value="notif_siap_ambil" @selected($jenis === 'notif_siap_ambil')>Notif Siap Ambil</option>
                    <option value="rekap_harian" @selected($jenis === 'rekap_harian')>Rekap Harian</option>
                    <option value="webhook_masuk" @selected($jenis === 'webhook_masuk')>Webhook Masuk</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Filter</button>
                @if ($search !== '' || $status || $jenis)
                    <a href="{{ route('operasional.whatsapp-logs.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <!-- Logs Table -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">Tujuan / Invoice</th>
                                <th class="px-4 py-3 text-left font-medium">Jenis &amp; Isi Pesan</th>
                                <th class="px-4 py-3 text-center font-medium">Percobaan</th>
                                <th class="px-4 py-3 text-center font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($logs as $log)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <p class="font-medium text-gray-900">+{{ $log->tujuan_nomor }}</p>
                                        @if ($log->transaksi)
                                            <a href="{{ route('operasional.transaksi.show', $log->transaksi) }}" class="text-xs font-medium text-[#f85322] hover:underline">
                                                {{ $log->transaksi->nomor_invoice }}
                                            </a>
                                        @else
                                            <span class="text-xs text-gray-400">Non-transaksi</span>
                                        @endif
                                        <p class="text-xs text-gray-400 mt-0.5">{{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i') }}</p>
                                    </td>
                                    <td class="px-4 py-3 max-w-md">
                                        <code class="text-xs font-semibold text-[#421b11]">{{ $log->jenis_pesan }}</code>
                                        <p class="text-xs text-gray-600 mt-1 whitespace-pre-line line-clamp-3">{{ $log->isi_pesan }}</p>
                                        @if ($log->response_gateway)
                                            <p class="text-[11px] text-gray-400 mt-1 truncate max-w-md" title="{{ $log->response_gateway }}">
                                                Gateway: {{ $log->response_gateway }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-700 whitespace-nowrap">
                                        {{ $log->jumlah_percobaan }}x
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $log->status_kirim === 'terkirim' ? 'bg-emerald-100 text-emerald-800' : ($log->status_kirim === 'gagal' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $log->status_kirim }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        @if ($log->status_kirim !== 'terkirim' && $log->jenis_pesan !== 'webhook_masuk')
                                            <form method="POST" action="{{ route('operasional.whatsapp-logs.retry', $log) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#421b11] hover:bg-[#482113] text-white text-xs font-semibold">
                                                    Kirim Ulang
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada log WhatsApp.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $logs->links() }}
</div>
@endsection
