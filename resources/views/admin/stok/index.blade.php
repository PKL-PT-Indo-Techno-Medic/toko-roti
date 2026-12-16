@extends('layouts.admin')
@section('title', 'Stok Harian')
@section('heading', 'Manajemen Stok Harian')

@section('content')
<div class="bg-white p-5 rounded-xl shadow-sm flex flex-wrap items-center justify-between gap-4">
    <div>
        <h3 class="font-semibold">Reset Massal Stok Harian</h3>
        <p class="text-xs text-gray-500">Atur seluruh stok produk aktif ke angka kuota awal (misal 0 atau 20).</p>
    </div>
    <form method="POST" action="{{ route('admin.stok.reset') }}" class="flex items-center gap-2" onsubmit="return confirm('Reset semua stok produk?')">
        @csrf
        <input type="number" min="0" name="kuota_reset" value="0" class="w-24 border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
        <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium">Reset Semua Stok</button>
    </form>
</div>

<form method="POST" action="{{ route('admin.stok.update') }}" class="bg-white rounded-xl shadow-sm overflow-hidden">
    @csrf
    @method('PUT')
    <div class="px-5 py-4 border-b border-[#F2E9E0] flex justify-between items-center">
        <h3 class="font-semibold">Perbarui Kuota Stok per Produk</h3>
        <button type="submit" class="px-4 py-2 bg-[#2F8F64] text-white rounded-lg text-sm font-medium">Simpan Semua Stok</button>
    </div>
    <table class="w-full text-sm text-left">
        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
            <tr>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Kategori</th>
                <th class="px-4 py-3 w-40">Stok Harian</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#F2E9E0]">
            @foreach($produks as $p)
                <tr>
                    <td class="px-4 py-3 font-medium">{{ $p->nama_produk }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $p->kategori->nama_kategori ?? '-' }}</td>
                    <td class="px-4 py-3">
                        <input type="number" min="0" name="stok[{{ $p->id }}]" value="{{ old("stok.{$p->id}", $p->stok_harian) }}"
                               class="w-28 border border-[#DFD2C5] rounded-lg px-3 py-1.5 text-sm" required>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</form>
@endsection