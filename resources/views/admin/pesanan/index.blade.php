@extends('layouts.admin')
@section('title', 'Manajemen Pesanan')
@section('heading', 'Manajemen Pesanan Operasional')

@section('content')
@php
    $tabs = [
        ''              => ['label' => 'Semua',         'count' => $statusCounts['semua']],
        'masuk_antrean' => ['label' => 'Masuk Antrean', 'count' => $statusCounts['masuk_antrean']],
        'diproses'      => ['label' => 'Diproses',      'count' => $statusCounts['diproses']],
        'siap_diambil'  => ['label' => 'Siap Diambil',  'count' => $statusCounts['siap_diambil']],
        'dikirim'       => ['label' => 'Sedang Diantar','count' => $statusCounts['dikirim']],
        'menunggu_dp'   => ['label' => 'Menunggu DP',   'count' => $statusCounts['menunggu_dp']],
        'selesai'       => ['label' => 'Selesai',       'count' => $statusCounts['selesai']],
        'batal'         => ['label' => 'Batal',         'count' => $statusCounts['batal']],
    ];
@endphp

<!-- 1. Tab Filter Status dengan Live Counter -->
<div class="flex flex-wrap gap-2">
    @foreach($tabs as $key => $tab)
        @php $isActive = $statusAktif === $key; @endphp
        <a href="{{ route('admin.pesanan.index', array_filter(['status' => $key, 'search' => $search, 'tipe_pesanan' => $tipe])) }}"
           class="px-4 py-2 rounded-lg text-sm font-medium transition flex items-center gap-2
                  {{ $isActive ? 'bg-[#421B11] text-white shadow-sm' : 'bg-white text-[#333333] shadow-xs hover:bg-[#F7ECE1]' }}">
            <span>{{ $tab['label'] }}</span>
            <span class="px-2 py-0.5 text-xs rounded-full {{ $isActive ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600' }}">
                {{ $tab['count'] }}
            </span>
        </a>
    @endforeach
</div>

<!-- 2. Bar Pencarian & Filter Tipe Pesanan -->
<div class="bg-white p-4 rounded-xl shadow-sm">
    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="flex flex-wrap items-center gap-3 text-sm">
        <input type="hidden" name="status" value="{{ $statusAktif }}">
        <input type="text" name="search" value="{{ $search }}"
               placeholder="Cari nomor invoice, nama pelanggan, atau nomor WA..."
               class="flex-1 min-w-[240px] border border-[#DFD2C5] rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-[#6B3318]/30">

        <select name="tipe_pesanan" class="border border-[#DFD2C5] rounded-lg px-3 py-2">
            <option value="">Semua Tipe Pesanan</option>
            <option value="langsung" @selected($tipe === 'langsung')>Langsung <i>(Walk-in)</i></option>
            <option value="preorder" @selected($tipe === 'preorder')>Pre-Order</option>
            <option value="kurir" @selected($tipe === 'kurir')>Diantar Kurir</option>
        </select>

        <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg font-medium">Cari</button>
        @if($search !== '' || $tipe !== '' || $statusAktif !== '')
            <a href="{{ route('admin.pesanan.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg">Reset</a>
        @endif
    </form>
</div>

<!-- 3. Tabel Pesanan Operasional Lengkap dengan Aksi Cepat -->
<div class="bg-white rounded-xl shadow-sm overflow-x-auto"
     x-data="{ buktiPreviewUrl: null, buktiPreviewInvoice: '' }"
     @keydown.escape.window="buktiPreviewUrl = null">
    <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-[#F2E9E0]">
            <tr>
                <th class="px-4 py-3">Invoice & Waktu</th>
                <th class="px-4 py-3">Pelanggan</th>
                <th class="px-4 py-3">Item Roti</th>
                <th class="px-4 py-3">Jadwal Ambil / Alamat</th>
                <th class="px-4 py-3">Total & Bayar</th>
                <th class="px-4 py-3">Status & WA</th>
                <th class="px-4 py-3 text-right">Aksi Cepat</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#F2E9E0]">
            @forelse($pesanans as $trx)
                @php
                    $metodeKirim = $trx->metode_pengiriman ?? 'ambil_toko';
                    $nextStatuses = \App\Services\OrderStatusService::nextAllowedStatuses($trx->status_pesanan, $metodeKirim);
                    $lastWa = $trx->whatsappLogs->sortByDesc('id')->first();
                    $isAktif = ! in_array($trx->status_pesanan, ['selesai', 'batal'], true);
                @endphp
                <tr class="hover:bg-gray-50/70 align-top"
                    x-data="{
                        waktuAmbil: '{{ $trx->waktu_ambil?->format('Y-m-d\TH:i') ?? '' }}',
                        infoOp: @js($trx->info_operasional ?? ''),
                        dapurRamai: false
                    }">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-[#6B3318]">{{ $trx->nomor_invoice }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $trx->created_at->format('d M Y, H:i') }}</div>
                        <div class="mt-1 flex flex-wrap gap-1">
                            <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium {{ $metodeKirim === 'diantar' ? 'bg-indigo-50 text-indigo-700' : 'bg-[#F7ECE1] text-[#6B3318]' }}">
                                {{ $metodeKirim === 'diantar' ? 'DIANTAR KURIR' : 'AMBIL DI TOKO' }}
                            </span>
                        </div>
                    </td>

                    <td class="px-4 py-3.5">
                        <div class="font-medium">{{ $trx->pelanggan->nama ?? 'Pelanggan Umum' }}</div>
                        <div class="text-xs text-gray-500">{{ $trx->pelanggan->no_whatsapp ?? '-' }}</div>
                        <div class="text-[11px] text-gray-400 mt-0.5">Kasir/PIC: {{ $trx->user->name ?? 'Pesanan Mandiri' }}</div>
                    </td>

                    <td class="px-4 py-3.5">
                        <ul class="space-y-0.5 text-xs">
                            @foreach($trx->detailTransaksis as $item)
                                <li>
                                    <span class="font-semibold">{{ $item->jumlah }}x</span>
                                    {{ $item->produkRoti->nama_produk ?? 'Produk Terhapus' }}
                                </li>
                            @endforeach
                        </ul>
                        @if($trx->catatan)
                            <div class="mt-1 text-[11px] text-amber-800 bg-amber-50 px-2 py-0.5 rounded">
                                Catatan: {{ $trx->catatan }}
                            </div>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 text-xs space-y-1">
                        @if($trx->waktu_ambil)
                            <div class="font-medium text-[#333333]">Estimasi: {{ $trx->waktu_ambil->format('d M Y, H:i') }}</div>
                        @else
                            <div class="text-gray-400">Belum dijadwalkan kasir</div>
                        @endif
                        @php $alamatTampil = $trx->alamat_pengiriman ?? $trx->pelanggan?->alamat; @endphp
                        @if($metodeKirim === 'diantar' && $alamatTampil)
                            <div class="text-gray-600 max-w-[190px]" title="{{ $alamatTampil }}">
                                Alamat: {{ $alamatTampil }}
                            </div>
                        @endif
                        @if($trx->info_operasional)
                            <div class="text-[#6B3318] font-medium">Info: {{ $trx->info_operasional }}</div>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 text-xs space-y-0.5">
                        <div class="font-semibold text-sm">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</div>
                        <div class="text-gray-500">{{ strtoupper($trx->metode_pembayaran) }} &bull; {{ $trx->total_item }} item</div>
                        @if((float) $trx->nominal_dp > 0)
                            <div class="text-[#2F8F64]">DP: Rp {{ number_format((float) $trx->nominal_dp, 0, ',', '.') }}</div>
                        @endif
                        @if((float) $trx->sisa_tagihan > 0 && $trx->status_pesanan !== 'batal')
                            <div class="font-semibold text-red-600">Sisa: Rp {{ number_format((float) $trx->sisa_tagihan, 0, ',', '.') }}</div>
                        @endif
                        @if($trx->bukti_dp)
                            @php $buktiSrc = str_starts_with($trx->bukti_dp, 'data:') ? $trx->bukti_dp : asset('storage/'.$trx->bukti_dp); @endphp
                            <button type="button"
                                    @click="buktiPreviewUrl = @js($buktiSrc); buktiPreviewInvoice = @js($trx->nomor_invoice)"
                                    class="inline-block text-[#1659A7] underline font-medium cursor-pointer">
                                Lihat Bukti DP
                            </button>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 space-y-1.5">
                        <div>
                            <x-status-badge :status="$trx->status_pesanan" :metode="$metodeKirim" />
                        </div>
                        @if($lastWa)
                            <div class="text-[11px] text-gray-500">
                                WA ({{ $lastWa->jenis_pesan }}):
                                <span class="font-medium {{ $lastWa->status_kirim === 'terkirim' ? 'text-[#2F8F64]' : ($lastWa->status_kirim === 'gagal' ? 'text-red-600' : 'text-amber-600') }}">
                                    {{ $lastWa->status_kirim }}
                                </span>
                            </div>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 text-right min-w-[240px]">
                        @if($isAktif && in_array($trx->status_pesanan, ['menunggu_dp', 'masuk_antrean', 'diproses'], true))
                            <div class="mb-2 space-y-1.5 text-left bg-[#FAF7F4] p-2 rounded-lg border border-[#EDE2D6]">
                                <label class="block text-[11px] font-medium text-[#6B3318]">
                                    Estimasi Siap / Jadwal ({{ $metodeKirim === 'diantar' ? 'Antar' : 'Ambil' }})
                                </label>
                                <input type="datetime-local" x-model="waktuAmbil"
                                       class="w-full border border-[#DFD2C5] bg-white rounded px-2 py-1 text-xs">
                                <input type="text" x-model="infoOp"
                                       placeholder="{{ $metodeKirim === 'diantar' ? 'Nama kurir / info antar...' : 'Info oven / catatan kasir...' }}"
                                       class="w-full border border-[#DFD2C5] bg-white rounded px-2 py-1 text-xs">
                                @if($trx->status_pesanan === 'menunggu_dp')
                                    <label class="inline-flex items-center gap-1.5 text-[11px] text-[#6B3318] cursor-pointer pt-0.5">
                                        <input type="checkbox" x-model="dapurRamai" class="rounded border-[#DFD2C5]">
                                        <span>Dapur ramai (masuk antrean)</span>
                                    </label>
                                @endif
                            </div>
                        @endif

                        <div class="flex flex-wrap justify-end gap-1.5">
                            {{-- Tombol Verifikasi DP Manual saat menunggu_dp --}}
                            @if($trx->status_pesanan === 'menunggu_dp')
                                <form method="POST" action="{{ route('admin.pesanan.verifikasi-dp', $trx) }}"
                                      data-confirm="Konfirmasi bahwa DP sebesar Rp {{ number_format((float) $trx->nominal_dp, 0, ',', '.') }} sudah diterima?"
                                      onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="waktu_ambil" :value="waktuAmbil">
                                    <input type="hidden" name="info_operasional" :value="infoOp">
                                    <input type="hidden" name="dapur_ramai" :value="dapurRamai ? '1' : '0'">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-lg text-xs font-medium">
                                        Verifikasi DP Lunas
                                    </button>
                                </form>
                            @endif

                            {{-- Tombol Masuk Antrean (+WA) --}}
                            @if(in_array('masuk_antrean', $nextStatuses, true) && $trx->status_pesanan !== 'menunggu_dp')
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="masuk_antrean">
                                    <input type="hidden" name="waktu_ambil" :value="waktuAmbil">
                                    <input type="hidden" name="info_operasional" :value="infoOp">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-medium">
                                        Masuk Antrean (+WA)
                                    </button>
                                </form>
                            @endif

                            {{-- Tombol Mulai Buat / Baking (+WA) saat status masuk_antrean --}}
                            @if(in_array('diproses', $nextStatuses, true) && $trx->status_pesanan === 'masuk_antrean')
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="diproses">
                                    <input type="hidden" name="waktu_ambil" :value="waktuAmbil">
                                    <input type="hidden" name="info_operasional" :value="infoOp">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-xs font-medium">
                                        {{ $metodeKirim === 'diantar' ? 'Persiapan & Baking (+WA)' : 'Mulai Buat (+WA)' }}
                                    </button>
                                </form>
                            @endif

                            {{-- Cabang A: Ready / Siap Diambil (+WA) khusus ambil_toko --}}
                            @if(in_array('siap_diambil', $nextStatuses, true))
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="siap_diambil">
                                    <input type="hidden" name="waktu_ambil" :value="waktuAmbil">
                                    <input type="hidden" name="info_operasional" :value="infoOp">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#6B4EB5] hover:bg-[#593da0] text-white rounded-lg text-xs font-medium">
                                        Ready / Siap Diambil (+WA)
                                    </button>
                                </form>
                            @endif

                            {{-- Cabang B: Kirim Kurir (+WA) khusus diantar --}}
                            @if(in_array('dikirim', $nextStatuses, true))
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="dikirim">
                                    <input type="hidden" name="waktu_ambil" :value="waktuAmbil">
                                    <input type="hidden" name="info_operasional" :value="infoOp">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-medium">
                                        Kirim Kurir (+WA)
                                    </button>
                                </form>
                            @endif

                            {{-- Tombol Pelunasan Sisa Tagihan saat serah terima --}}
                            @if(in_array($trx->status_pesanan, ['diproses', 'siap_diambil', 'dikirim'], true) && (float) $trx->sisa_tagihan > 0)
                                <form method="POST" action="{{ route('admin.pesanan.pelunasan', $trx) }}"
                                      data-confirm="Terima pelunasan sisa tagihan Rp {{ number_format((float) $trx->sisa_tagihan, 0, ',', '.') }} dan selesaikan pesanan?"
                                      onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="nominal_pelunasan" value="{{ (float) $trx->sisa_tagihan }}">
                                    <input type="hidden" name="metode_pelunasan" value="tunai">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-xs font-medium">
                                        Lunasi Sisa (Rp {{ number_format((float) $trx->sisa_tagihan, 0, ',', '.') }})
                                    </button>
                                </form>
                            @endif

                            @if(in_array('selesai', $nextStatuses, true) && (float) $trx->sisa_tagihan <= 0)
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="selesai">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-lg text-xs font-medium">
                                        Selesaikan
                                    </button>
                                </form>
                            @endif

                            @if(in_array('batal', $nextStatuses, true))
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}"
                                      onsubmit="return confirm('Batalkan pesanan {{ $trx->nomor_invoice }}? Stok roti akan dikembalikan otomatis.')">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="batal">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 rounded-lg text-xs font-medium">
                                        Batalkan
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('admin.laporan.show', $trx) }}"
                               class="px-2.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-[#333333] rounded-lg text-xs font-medium">
                                Detail
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-10 text-center text-gray-400">
                        Belum ada pesanan yang cocok dengan filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="p-4 border-t border-[#F2E9E0]">
        {{ $pesanans->links() }}
    </div>

    <!-- Modal Pratinjau Bukti Transfer DP (Mendukung Base64 data: URL & Storage) -->
    <div x-show="buktiPreviewUrl"
         x-cloak
         @click.self="buktiPreviewUrl = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-xl space-y-4">
            <div class="flex items-center justify-between border-b border-[#F2E9E0] pb-3">
                <h3 class="font-bold text-sm text-[#421B11]">
                    Bukti Transfer DP &bull; <span x-text="buktiPreviewInvoice"></span>
                </h3>
                <button type="button"
                        @click="buktiPreviewUrl = null"
                        class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold cursor-pointer">
                    &times;
                </button>
            </div>
            <div class="bg-gray-50 rounded-xl p-2 flex items-center justify-center max-h-[70vh] overflow-auto">
                <img :src="buktiPreviewUrl" alt="Bukti Transfer DP" class="max-w-full max-h-[65vh] object-contain rounded-lg">
            </div>
        </div>
    </div>
</div>
@endsection
