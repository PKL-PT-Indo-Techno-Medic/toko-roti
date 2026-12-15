<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Manajemen Pengguna</h2>
                <p class="text-sm text-gray-500 mt-0.5">Kelola akun Admin dan Kasir beserta status aktifnya.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-[#f85322] hover:bg-[#e14416] text-white text-sm font-semibold transition-colors">
                + Tambah User
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
            <x-flash-alerts />

            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama atau email..."
                    class="flex-1 min-w-[200px] rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]"
                >
                <select name="role" class="rounded-lg border-gray-300 text-sm focus:border-[#421b11] focus:ring-[#421b11]">
                    <option value="">Semua Role</option>
                    <option value="admin" @selected($role === 'admin')>Admin</option>
                    <option value="kasir" @selected($role === 'kasir')>Kasir</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] text-white text-sm font-semibold">Filter</button>
                @if ($search !== '' || $role)
                    <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-lg bg-gray-200 text-gray-700 text-sm font-medium">Reset</a>
                @endif
            </form>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                            <tr>
                                <th class="px-5 py-3 text-left font-medium">Nama</th>
                                <th class="px-5 py-3 text-left font-medium">Email</th>
                                <th class="px-5 py-3 text-center font-medium">Role</th>
                                <th class="px-5 py-3 text-center font-medium">Status</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3.5 font-medium text-gray-900">
                                        {{ $item->name }}
                                        @if ($item->id === auth()->id())
                                            <span class="ml-1 text-xs text-gray-400">(Anda)</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-gray-600">{{ $item->email }}</td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $item->role === 'admin' ? 'bg-[#421b11] text-[#fff47b]' : 'bg-orange-100 text-orange-800' }}">
                                            {{ $item->role }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                        <a href="{{ route('admin.users.edit', $item) }}" class="text-sm font-medium text-[#421b11] hover:underline">Edit</a>
                                        @if ($item->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle-active', $item) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-sm font-medium text-amber-700 hover:underline">
                                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus user ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-medium text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-gray-500">Belum ada data pengguna.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $users->links() }}
        </div>
    </div>
</x-app-layout>
