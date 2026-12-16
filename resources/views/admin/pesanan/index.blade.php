@extends('layouts.admin')
@section('title', 'Manajemen Pesanan')
@section('heading', 'Manajemen Pesanan Operasional')

@section('content')
@php
    $tabs = [
        ''             => ['label' => 'Semua',        'count' => $statusCounts['semua']],
        'diproses'     => ['label' => 'Diproses',     'count' => $statusCounts['diproses']],
        'siap_diambil' => ['label' => 'Siap Diambil', 'count' => $statusCounts['siap_diambil']],
        'menunggu_dp'  => ['label' => 'Menunggu DP',  'count' => $statusCounts['menunggu_dp']],
        'selesai'      => ['label' => 'Selesai',      'count' => $statusCounts['selesai']],
        'batal'        => ['label' => 'Batal',        'count' => $statusCounts['batal']],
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
        </select>

        <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg font-medium">Cari</button>
        @if($search !== '' || $tipe !== '' || $statusAktif !== '')
            <a href="{{ route('admin.pesanan.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg">Reset</a>
        @endif
    </form>
</div>

<!-- 3. Tabel Pesanan Operasional Lengkap dengan Aksi Cepat -->
<div class="bg-white rounded-xl shadow-sm overflow-x-auto">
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
                    $nextStatuses = \App\Services\OrderStatusService::nextAllowedStatuses($trx->status_pesanan);
                    $lastWa = $trx->whatsappLogs->sortByDesc('id')->first();
                @endphp
                <tr class="hover:bg-gray-50/70 align-top">
                    <td class="px-4 py-3.5">
                        <div class="font-semibold text-[#6B3318]">{{ $trx->nomor_invoice }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $trx->created_at->format('d M Y, H:i') }}</div>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded text-[11px] font-medium {{ $trx->tipe_pesanan === 'preorder' ? 'bg-purple-50 text-[#6B4EB5]' : 'bg-gray-100 text-gray-600' }}">
                            {{ strtoupper($trx->tipe_pesanan) }}
                        </span>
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
                    </td>

                    <td class="px-4 py-3.5 text-xs">
                        @if($trx->waktu_ambil)
                            <div class="font-medium text-[#333333]">Ambil: {{ $trx->waktu_ambil->format('d M Y, H:i') }}</div>
                        @else
                            <div class="text-gray-400">Ambil langsung</div>
                        @endif
                        @if($trx->pelanggan?->alamat)
                            <div class="text-gray-500 mt-0.5 max-w-[180px] truncate" title="{{ $trx->pelanggan->alamat }}">
                                {{ $trx->pelanggan->alamat }}
                            </div>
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
                            <a href="{{ asset('storage/'.$trx->bukti_dp) }}" target="_blank" class="inline-block text-[#6B3318] underline font-medium">
                                Lihat Bukti DP
                            </a>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 space-y-1.5">
                        <div>
                            <x-status-badge :status="$trx->status_pesanan" />
                        </div>
                        @if($lastWa)
                            <div class="text-[11px] text-gray-500">
                                WA:
                                <span class="font-medium {{ $lastWa->status_kirim === 'terkirim' ? 'text-[#2F8F64]' : ($lastWa->status_kirim === 'gagal' ? 'text-red-600' : 'text-amber-600') }}">
                                    {{ $lastWa->status_kirim }}
                                </span>
                            </div>
                        @endif
                    </td>

                    <td class="px-4 py-3.5 text-right">
                        <div class="flex flex-wrap justify-end gap-1.5">
                            {{-- Tombol Verifikasi DP Manual saat menunggu_dp --}}
                            @if($trx->status_pesanan === 'menunggu_dp')
                                <form method="POST" action="{{ route('admin.pesanan.verifikasi-dp', $trx) }}"
                                      data-confirm="Konfirmasi bahwa DP sebesar Rp {{ number_format((float) $trx->nominal_dp, 0, ',', '.') }} sudah diterima?"
                                      onsubmit="return confirm(this.dataset.confirm)">
                                    @csrf @method('PATCH')
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-lg text-xs font-medium">
                                        Verifikasi DP Lunas
                                    </button>
                                </form>
                            @endif

                            {{-- Tombol Pelunasan Sisa Tagihan saat pelanggan mengambil roti --}}
                            @if(in_array($trx->status_pesanan, ['diproses', 'siap_diambil'], true) && (float) $trx->sisa_tagihan > 0)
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

                            @if(in_array('siap_diambil', $nextStatuses, true))
                                <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="siap_diambil">
                                    <button type="submit"
                                            class="px-2.5 py-1.5 bg-[#6B4EB5] hover:bg-[#593da0] text-white rounded-lg text-xs font-medium">
                                        Siap Diambil (+WA)
                                    </button>
                                </form>
                            @endif

                            @if(in_array('selesai', $nextStatuses, true))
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
</div>
@endsection
