<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Master Produk Roti</h2>
                <p class="text-sm text-gray-500 mt-0.5">Kelola katalog menu, harga jual, stok harian, dan gambar produk.</p>
            </div>
            <a href="{{ route('admin.produk.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
                + Tambah Produk
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <x-flash-alerts />

            <form method="GET" action="{{ route('admin.produk.index') }}" class="flex flex-wrap gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama produk..."
                    class="flex-1 min-w-[200px] rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <select name="kategori_id" class="rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected((string) $kategoriId === (string) $kat->id)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Filter</button>
                @if ($search !== '' || $kategoriId)
                    <a href="{{ route('admin.produk.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">Produk</th>
                                <th class="px-4 py-3 text-left font-medium">Kategori</th>
                                <th class="px-4 py-3 text-right font-medium">Harga Jual</th>
                                <th class="px-4 py-3 text-center font-medium">Stok Harian</th>
                                <th class="px-4 py-3 text-center font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($produks as $produk)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_produk }}" class="size-11 rounded-lg object-contain bg-gray-50 border border-gray-100 shrink-0">
                                            <div class="min-w-0">
                                                <p class="font-medium text-gray-900">{{ $produk->nama_produk }}</p>
                                                @if ($produk->deskripsi_singkat)
                                                    <p class="text-xs text-gray-500 truncate max-w-xs">{{ $produk->deskripsi_singkat }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                        {{ $produk->kategori?->nama_kategori ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900 whitespace-nowrap">
                                        Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $produk->stok_harian === 0 ? 'bg-red-100 text-red-700' : ($produk->stok_harian <= 5 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                            {{ $produk->stok_harian }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $produk->is_tersedia ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ $produk->is_tersedia ? 'Tersedia' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('admin.produk.edit', $produk) }}" class="text-sm font-medium text-[#421b11] hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('admin.produk.destroy', $produk) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">Belum ada data produk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $produks->links() }}
        </div>
    </div>
</x-app-layout>
