@extends('layouts.admin')
@section('title', 'Kategori Roti')
@section('heading', 'Data Kategori Roti')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold mb-4">{{ $editItem ? 'Edit Kategori' : 'Tambah Kategori Baru' }}</h3>
        <form method="POST" action="{{ $editItem ? route('admin.kategori.update', $editItem) : route('admin.kategori.store') }}" class="space-y-4">
            @csrf
            @if($editItem) @method('PUT') @endif
            <div>
                <label class="block text-sm font-medium mb-1">Nama Kategori</label>
                <input type="text" name="nama_kategori" value="{{ old('nama_kategori', $editItem->nama_kategori ?? '') }}"
                       class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-sm font-medium">Simpan</button>
                @if($editItem)
                    <a href="{{ route('admin.kategori.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama Kategori</th>
                    <th class="px-4 py-3">Jumlah Produk</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @forelse($kategoris as $kat)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $kat->nama_kategori }}</td>
                        <td class="px-4 py-3">{{ $kat->produk_rotis_count }}</td>
                        <td class="px-4 py-3 flex gap-3">
                            <a href="{{ route('admin.kategori.index', ['edit' => $kat->id]) }}" class="text-[#6B3318] hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.kategori.destroy', $kat) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection