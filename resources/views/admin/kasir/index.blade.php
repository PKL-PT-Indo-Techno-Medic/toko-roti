@extends('layouts.admin')
@section('title', 'Akun Kasir')
@section('heading', 'Data Pengguna / Akun Kasir')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold mb-4">{{ $editItem ? 'Edit Akun Kasir' : 'Tambah Akun Kasir' }}</h3>
        <form method="POST" action="{{ $editItem ? route('admin.kasir.update', $editItem) : route('admin.kasir.store') }}" class="space-y-3">
            @csrf
            @if($editItem) @method('PUT') @endif
            <div>
                <label class="block text-sm font-medium mb-1">Nama Kasir</label>
                <input type="text" name="name" value="{{ old('name', $editItem->name ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $editItem->email ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Kata Sandi {{ $editItem ? '(Kosongkan jika tetap)' : '(Min. 8 karakter)' }}</label>
                <input type="password" name="password" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" {{ $editItem ? '' : 'required' }}>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" id="kasir_active" name="is_active" value="1" @checked(old('is_active', $editItem->is_active ?? true))>
                <label for="kasir_active" class="text-sm">Akun Aktif</label>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-sm font-medium">Simpan</button>
                @if($editItem)
                    <a href="{{ route('admin.kasir.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @foreach($kasirs as $k)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $k->name }}</td>
                        <td class="px-4 py-3">{{ $k->email }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $k->is_active ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : 'bg-red-100 text-red-700' }}">
                                {{ $k->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 space-x-3">
                            <a href="{{ route('admin.kasir.index', ['edit' => $k->id]) }}" class="text-[#6B3318] hover:underline">Edit</a>
                            <form method="POST" action="{{ route('admin.kasir.toggle', $k) }}" class="inline">
                                @csrf @method('PATCH')
                                <button class="{{ $k->is_active ? 'text-red-600' : 'text-[#2F8F64]' }} hover:underline">
                                    {{ $k->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection