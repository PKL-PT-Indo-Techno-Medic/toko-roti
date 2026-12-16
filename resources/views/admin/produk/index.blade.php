@extends('layouts.admin')
@section('title', 'Produk Roti')
@section('heading', 'Data Produk Roti')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold mb-4">{{ $editItem ? 'Edit Produk Roti' : 'Tambah Produk Roti' }}</h3>
        <form method="POST" action="{{ $editItem ? route('admin.produk.update', $editItem) : route('admin.produk.store') }}" class="space-y-3">
            @csrf
            @if($editItem) @method('PUT') @endif

            <div>
                <label for="kategori_id" class="block text-sm font-medium mb-1">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected(old('kategori_id', $editItem->kategori_id ?? '') == $kat->id)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="nama_produk" class="block text-sm font-medium mb-1">Nama Produk</label>
                <input id="nama_produk" type="text" name="nama_produk" value="{{ old('nama_produk', $editItem->nama_produk ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label for="harga_jual" class="block text-sm font-medium mb-1">Harga Jual (Rp)</label>
                <input id="harga_jual" type="number" min="0" name="harga_jual" value="{{ old('harga_jual', $editItem->harga_jual ?? 0) }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label for="stok_harian" class="block text-sm font-medium mb-1">Stok Harian</label>
                <input id="stok_harian" type="number" min="0" name="stok_harian" value="{{ old('stok_harian', $editItem->stok_harian ?? 0) }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="is_tersedia" value="0">
                <input type="checkbox" id="is_tersedia" name="is_tersedia" value="1"
                       @checked(old('is_tersedia', $editItem->is_tersedia ?? true))>
                <label for="is_tersedia" class="text-sm">Tersedia di Katalog & POS</label>
            </div>
            <div>
                <label for="estimasi_jam_buat" class="block text-sm font-medium mb-1">Estimasi Jam Buat (Opsional)</label>
                <input id="estimasi_jam_buat" type="number" min="1" max="168" name="estimasi_jam_buat"
                       value="{{ old('estimasi_jam_buat', $editItem->estimasi_jam_buat ?? '') }}"
                       placeholder="Kosong = ikut default toko"
                       class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="bisa_dibuat_po" value="0">
                <input type="checkbox" id="bisa_dibuat_po" name="bisa_dibuat_po" value="1"
                       @checked(old('bisa_dibuat_po', $editItem->bisa_dibuat_po ?? true))>
                <label for="bisa_dibuat_po" class="text-sm">Boleh Dibuat (PO) jika stok 0</label>
            </div>
            <p class="text-xs text-gray-500">Aset gambar otomatis membaca <code>public/images/produk/{id}.jpg</code>.</p>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-sm font-medium">Simpan</button>
                @if($editItem)
                    <a href="{{ route('admin.produk.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">ID & Foto</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Harga</th>
                    <th class="px-4 py-3">Stok</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @foreach($produks as $p)
                    <tr>
                        <td class="px-4 py-3 flex items-center gap-2">
                            <img src="{{ $p->gambar_url }}" alt="{{ $p->nama_produk }}" class="w-10 h-10 rounded object-cover border border-[#EDE2D6]">
                            <span class="text-xs text-gray-400">#{{ $p->id }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $p->nama_produk }}</div>
                            <div class="text-xs text-gray-500">{{ $p->kategori->nama_kategori ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">Rp {{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $p->stok_harian }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $p->is_tersedia ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : 'bg-gray-200 text-gray-600' }}">
                                {{ $p->is_tersedia ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 space-x-2">
                            <a href="{{ route('admin.produk.index', ['edit' => $p->id]) }}" class="text-[#6B3318] hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.produk.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection