<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - Toko Roti Makmur Sejahtera Abadi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', Arial, sans-serif; color: #333333; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen" x-data="{ sidebarOpen: false }">
    <div class="flex min-h-screen">
        <!-- Sidebar Desktop & Mobile Drawer -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-30 w-64 bg-[#1659A7] text-white transform transition-transform duration-200 lg:translate-x-0 lg:static lg:inset-0 flex flex-col">
            <div class="p-5 border-b border-white/15 flex items-center justify-between">
                <div>
                    <h1 class="font-bold text-lg leading-tight">Toko Roti MSA</h1>
                    <p class="text-xs text-blue-100">Panel Admin / Owner</p>
                </div>
                <button @click="sidebarOpen = false" class="lg:hidden text-white text-xl">&times;</button>
            </div>

            <nav class="flex-1 p-4 space-y-1 text-sm">
                @php
                    $menus = [
                        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'match' => 'admin.dashboard'],
                        ['route' => 'admin.kategori.index', 'label' => 'Kategori Roti', 'match' => 'admin.kategori.*'],
                        ['route' => 'admin.produk.index', 'label' => 'Produk Roti', 'match' => 'admin.produk.*'],
                        ['route' => 'admin.stok.index', 'label' => 'Stok Harian', 'match' => 'admin.stok.*'],
                        ['route' => 'admin.pelanggan.index', 'label' => 'Data Pelanggan', 'match' => 'admin.pelanggan.*'],
                        ['route' => 'admin.kasir.index', 'label' => 'Akun Kasir', 'match' => 'admin.kasir.*'],
                        ['route' => 'admin.pesanan.index', 'label' => 'Manajemen Pesanan', 'match' => 'admin.pesanan.*'],
                        ['route' => 'admin.laporan.index', 'label' => 'Laporan Penjualan', 'match' => 'admin.laporan.*'],
                    ];
                @endphp

                @foreach($menus as $menu)
                    <a href="{{ route($menu['route']) }}"
                       class="block px-3 py-2.5 rounded-lg transition {{ request()->routeIs($menu['match']) ? 'bg-white text-[#1659A7] font-semibold' : 'text-blue-50 hover:bg-white/10' }}">
                        {{ $menu['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="p-4 border-t border-white/15 text-xs space-y-2">
                <div class="text-blue-100">{{ auth()->user()->name }}</div>
                <a href="{{ route('profile.edit') }}" class="block text-white/90 hover:underline">Ubah Kata Sandi</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left text-red-200 hover:text-white font-medium">Keluar</button>
                </form>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true" class="lg:hidden px-2.5 py-1.5 border rounded text-[#1659A7]">&#9776;</button>
                    <h2 class="text-lg font-bold text-[#333333]">@yield('heading', 'Dashboard Admin')</h2>
                </div>
                <span class="text-xs px-3 py-1 rounded-full bg-blue-50 text-[#1659A7] font-medium">
                    {{ now()->format('d M Y') }}
                </span>
            </header>

            <main class="p-6 flex-1 space-y-6">
                @if(session('success'))
                    <div class="p-4 rounded-lg bg-[#2F8F64]/10 border border-[#2F8F64] text-[#2F8F64] text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-lg bg-red-50 border border-red-400 text-red-700 text-sm font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-lg bg-red-50 border border-red-400 text-red-700 text-sm">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>