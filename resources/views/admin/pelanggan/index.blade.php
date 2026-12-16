@extends('layouts.admin')
@section('title', 'Data Pelanggan')
@section('heading', 'Data Pelanggan')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold mb-4 text-[#6B4EB5]">{{ $editItem ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h3>
        <form method="POST" action="{{ $editItem ? route('admin.pelanggan.update', $editItem) : route('admin.pelanggan.store') }}" class="space-y-3">
            @csrf
            @if($editItem) @method('PUT') @endif
            <div>
                <label class="block text-sm font-medium mb-1">Nama Pelanggan</label>
                <input type="text" name="nama" value="{{ old('nama', $editItem->nama ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Nomor WhatsApp</label>
                <input type="text" name="no_whatsapp" placeholder="0812xxxx" value="{{ old('no_whatsapp', $editItem->no_whatsapp ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Alamat (Opsional)</label>
                <textarea name="alamat" rows="3" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm">{{ old('alamat', $editItem->alamat ?? '') }}</textarea>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-[#6B4EB5] text-white rounded-lg text-sm font-medium">Simpan</button>
                @if($editItem)
                    <a href="{{ route('admin.pelanggan.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-[#F2E9E0]">
            <form method="GET" class="flex gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau nomor WhatsApp..." class="flex-1 border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm">
                <button class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-sm">Cari</button>
            </form>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">WhatsApp</th>
                    <th class="px-4 py-3">Alamat</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @forelse($pelanggans as $pel)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $pel->nama }}</td>
                        <td class="px-4 py-3">{{ $pel->no_whatsapp }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $pel->alamat ?: '-' }}</td>
                        <td class="px-4 py-3 space-x-2">
                            <a href="{{ route('admin.pelanggan.index', ['edit' => $pel->id]) }}" class="text-[#6B3318] hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.pelanggan.destroy', $pel) }}" class="inline" onsubmit="return confirm('Hapus pelanggan ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600 hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400">Data pelanggan tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $pelanggans->links() }}</div>
    </div>
</div>
@endsection