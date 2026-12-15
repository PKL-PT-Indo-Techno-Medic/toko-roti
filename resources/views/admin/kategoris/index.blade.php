<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Master Kategori Roti</h2>
                <p class="text-sm text-gray-500 mt-0.5">Kelola pengelompokan menu toko roti.</p>
            </div>
            <a href="{{ route('admin.kategoris.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
                + Tambah Kategori
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <x-flash-alerts />

            <form method="GET" action="{{ route('admin.kategoris.index') }}" class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama kategori..."
                    class="flex-1 rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.kategoris.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Nama Kategori</th>
                            <th class="px-5 py-3 text-center font-medium">Jumlah Produk</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($kategoris as $kategori)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3.5 font-medium text-gray-900">{{ $kategori->nama_kategori }}</td>
                                <td class="px-5 py-3.5 text-center text-gray-600">{{ $kategori->produk_rotis_count }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('admin.kategoris.edit', $kategori) }}" class="text-sm font-medium text-[#421b11] hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.kategoris.destroy', $kategori) }}" class="inline" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-gray-500">Belum ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $kategoris->links() }}
        </div>
    </div>
</x-app-layout>
