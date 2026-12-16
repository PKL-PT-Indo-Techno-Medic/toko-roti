@extends('layouts.admin')
@section('title', 'Manajemen Pembuatan Roti')
@section('heading', 'Manajemen Pembuatan Roti & Antrean Dapur')

@section('content')
<!-- 1. Kartu Pengaturan Global & Profil Toko -->
<div class="bg-white p-5 rounded-xl shadow-sm">
    <div class="mb-4">
        <h3 class="font-semibold text-base text-[#6B3318]">Pengaturan Waktu Pembuatan Default, Jam Operasional &amp; Profil Toko</h3>
        <p class="text-xs text-gray-500">Berlaku otomatis untuk estimasi produk serta info toko (alamat, kontak, Google Maps) yang tampil di struk &amp; WhatsApp pelanggan.</p>
    </div>

    <form method="POST" action="{{ route('admin.produksi.pengaturan') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end text-sm">
        @csrf
        @method('PUT')
        <div>
            <label class="block font-medium mb-1">Rata-rata Pembuatan (Jam)</label>
            <input type="number" min="1" max="168" name="estimasi_buat_default_jam"
                   value="{{ old('estimasi_buat_default_jam', $estimasiDefault) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2" required>
        </div>
        <div>
            <label class="block font-medium mb-1">Jam Buka Toko</label>
            <input type="time" name="jam_buka_toko" value="{{ old('jam_buka_toko', $jamBuka) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2" required>
        </div>
        <div>
            <label class="block font-medium mb-1">Jam Tutup Toko</label>
            <input type="time" name="jam_tutup_toko" value="{{ old('jam_tutup_toko', $jamTutup) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2" required>
        </div>
        <div>
            <label class="block font-medium mb-1">Nama Toko</label>
            <input type="text" name="nama_toko" maxlength="150"
                   value="{{ old('nama_toko', $namaToko) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2"
                   placeholder="Toko Roti Makmur Sejahtera Abadi">
        </div>
        <div class="md:col-span-2">
            <label class="block font-medium mb-1">Alamat Lengkap Toko</label>
            <input type="text" name="alamat_toko" maxlength="300"
                   value="{{ old('alamat_toko', $alamatToko) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2"
                   placeholder="Jl. Raya Makmur Sejahtera No. 88...">
        </div>
        <div>
            <label class="block font-medium mb-1">Kontak / WA Kasir</label>
            <input type="text" name="kontak_toko" maxlength="50"
                   value="{{ old('kontak_toko', $kontakToko) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2"
                   placeholder="0851-9124-1440">
        </div>
        <div>
            <label class="block font-medium mb-1">Link Google Maps Toko</label>
            <input type="url" name="link_maps_toko" maxlength="300"
                   value="{{ old('link_maps_toko', $linkMapsToko) }}"
                   class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2"
                   placeholder="https://maps.google.com/?q=...">
        </div>
        <div class="md:col-span-4 flex justify-end">
            <button type="submit" class="px-5 py-2.5 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg font-medium">
                Simpan Pengaturan &amp; Profil Toko
            </button>
        </div>
    </form>
</div>

<!-- 2. Antrean Produksi Dapur Real-Time -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Rekap Total per Jenis Roti -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden h-fit">
        <div class="px-5 py-4 border-b border-[#F2E9E0] bg-purple-50/50">
            <h3 class="font-semibold text-[#6B4EB5]">Rekap Wajib Panggang</h3>
            <p class="text-xs text-gray-500">Akumulasi roti yang perlu dibuat dari pesanan aktif.</p>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3 text-right">Qty Buat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @forelse($rekapDapur as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $item->produkRoti->nama_produk ?? 'Produk Terhapus' }}</div>
                            <div class="text-xs text-gray-400">dari {{ $item->jumlah_pesanan }} pesanan</div>
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-[#6B4EB5] text-base">
                            {{ $item->total_panggang }} pcs
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-4 py-6 text-center text-gray-400">Tidak ada antrean pembuatan saat ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Daftar Pesanan Berdasarkan Deadline Ambil Terdekat -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-x-auto">
        <div class="px-5 py-4 border-b border-[#F2E9E0] flex justify-between items-center">
            <div>
                <h3 class="font-semibold">Antrean Pesanan Dapur (Urut Deadline Ambil)</h3>
                <p class="text-xs text-gray-500">Klik "Selesai Panggang (+WA)" segera setelah roti selesai dipanggang.</p>
            </div>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Deadline Ambil</th>
                    <th class="px-4 py-3">Invoice & Pelanggan</th>
                    <th class="px-4 py-3">Item Perlu Dibuat</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @forelse($antreanPesanan as $trx)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            @if($trx->waktu_ambil)
                                <div class="font-semibold {{ $trx->waktu_ambil->isPast() ? 'text-red-600' : 'text-[#6B3318]' }}">
                                    {{ $trx->waktu_ambil->format('d M Y, H:i') }}
                                </div>
                                <div class="text-xs text-gray-500">{{ $trx->waktu_ambil->diffForHumans() }}</div>
                            @else
                                <span class="text-xs text-gray-400">Tanpa jadwal</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $trx->nomor_invoice }}</div>
                            <div class="text-xs text-gray-500">{{ $trx->pelanggan->nama ?? 'Umum' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <ul class="space-y-1 text-xs">
                                @foreach($trx->detailTransaksis as $det)
                                    <li>
                                        <span class="font-bold text-[#6B4EB5]">{{ $det->jumlah_perlu_dibuat }}x</span>
                                        {{ $det->produkRoti->nama_produk ?? '-' }}
                                        @if($det->jumlah_dari_stok > 0)
                                            <span class="text-gray-400">(+{{ $det->jumlah_dari_stok }} dari stok)</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.pesanan.update-status', $trx) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status_pesanan" value="siap_diambil">
                                <button type="submit" class="px-3 py-1.5 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-lg text-xs font-medium">
                                    Selesai Panggang (+WA)
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Semua pesanan produksi sudah selesai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- 3. Pengaturan Estimasi & Izin Pre-Order per Produk Roti -->
<form method="POST" action="{{ route('admin.produksi.produk') }}" class="bg-white rounded-xl shadow-sm overflow-x-auto">
    @csrf
    @method('PUT')
    <div class="px-5 py-4 border-b border-[#F2E9E0] flex flex-wrap justify-between items-center gap-3">
        <div>
            <h3 class="font-semibold">Konfigurasi Estimasi Pembuatan per Produk Roti</h3>
            <p class="text-xs text-gray-500">Kosongkan kolom jam agar produk otomatis mengikuti durasi default toko ({{ $estimasiDefault }} jam).</p>
        </div>
        <button type="submit" class="px-4 py-2 bg-[#2F8F64] hover:bg-[#257451] text-white rounded-lg text-sm font-medium">
            Simpan Semua Pengaturan Produk
        </button>
    </div>

    <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
            <tr>
                <th class="px-4 py-3">Produk Roti</th>
                <th class="px-4 py-3">Stok Etalase</th>
                <th class="px-4 py-3">Status di Landing Page</th>
                <th class="px-4 py-3 w-48">Estimasi Khusus (Jam)</th>
                <th class="px-4 py-3">Boleh Dibuat (PO) jika Stok 0?</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#F2E9E0]">
            @foreach($produks as $p)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $p->nama_produk }}</div>
                        <div class="text-xs text-gray-400">{{ $p->kategori->nama_kategori ?? '-' }}</div>
                    </td>
                    <td class="px-4 py-3 font-semibold">{{ $p->stok_harian }}</td>
                    <td class="px-4 py-3">
                        @if($p->status_ketersediaan === 'tersedia')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#2F8F64]/15 text-[#2F8F64]">Tersedia (Siap Ambil)</span>
                        @elseif($p->status_ketersediaan === 'perlu_dibuat')
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Perlu Dibuat • Est. {{ $p->estimasi_efektif_jam }} Jam</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Habis / Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <input type="number" min="1" max="168"
                               name="produk[{{ $p->id }}][estimasi_jam_buat]"
                               value="{{ old("produk.{$p->id}.estimasi_jam_buat", $p->estimasi_jam_buat) }}"
                               placeholder="Default ({{ $estimasiDefault }} jam)"
                               class="w-40 border border-[#DFD2C5] rounded-lg px-3 py-1.5 text-sm">
                    </td>
                    <td class="px-4 py-3">
                        <input type="hidden" name="produk[{{ $p->id }}][bisa_dibuat_po]" value="0">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox"
                                   name="produk[{{ $p->id }}][bisa_dibuat_po]"
                                   value="1"
                                   @checked(old("produk.{$p->id}.bisa_dibuat_po", $p->bisa_dibuat_po))
                                   class="rounded border-gray-300 text-[#6B3318]">
                            <span class="text-xs text-gray-600">Ya, tampilkan "Perlu Dibuat"</span>
                        </label>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</form>
@endsection
