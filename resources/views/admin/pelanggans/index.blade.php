<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Data Pelanggan</h2>
            <p class="text-sm text-gray-500 mt-0.5">Daftar pelanggan dan riwayat transaksi di Toko Roti.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <x-flash-alerts />

            <form method="GET" action="{{ route('admin.pelanggans.index') }}" class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama pelanggan atau nomor WhatsApp..."
                    class="flex-1 rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.pelanggans.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left font-medium">Nama</th>
                                <th class="px-5 py-3 text-left font-medium">WhatsApp</th>
                                <th class="px-5 py-3 text-left font-medium">Alamat</th>
                                <th class="px-5 py-3 text-center font-medium">Transaksi</th>
                                <th class="px-5 py-3 text-right font-medium">Total Belanja Sah</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($pelanggans as $pelanggan)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3.5 font-medium text-gray-900">{{ $pelanggan->nama }}</td>
                                    <td class="px-5 py-3.5 text-gray-600">+{{ $pelanggan->no_whatsapp }}</td>
                                    <td class="px-5 py-3.5 text-gray-500 max-w-xs truncate">{{ $pelanggan->alamat ?: '-' }}</td>
                                    <td class="px-5 py-3.5 text-center text-gray-700">{{ $pelanggan->transaksis_count }}</td>
                                    <td class="px-5 py-3.5 text-right font-semibold text-gray-900 whitespace-nowrap">
                                        Rp {{ number_format((float) ($pelanggan->total_belanja_sah ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('admin.pelanggans.show', $pelanggan) }}" class="text-sm font-medium text-[#f85322] hover:underline">Riwayat</a>
                                        <a href="{{ route('admin.pelanggans.edit', $pelanggan) }}" class="text-sm font-medium text-[#421b11] hover:underline">Edit</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-gray-500">Belum ada data pelanggan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $pelanggans->links() }}
        </div>
    </div>
</x-app-layout>
