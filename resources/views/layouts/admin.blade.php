<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') - Toko Roti Makmur Sejahtera Abadi</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="/favicon.ico">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, sans-serif; color: #333333; }
    </style>
</head>
<body class="bg-[#FAF7F4] min-h-screen antialiased"
      x-data="{
          sidebarOpen: false,
          sidebarPinned: false,
          sidebarHovered: false,
          get isExpanded() { return this.sidebarPinned || this.sidebarHovered; }
      }">
    <div class="flex min-h-screen">
        <!-- Mobile Backdrop (flat, zero blur for instant response) -->
        <div x-show="sidebarOpen"
             x-cloak
             @click="sidebarOpen = false"
             class="fixed inset-0 z-20 bg-[#290F0A]/30 lg:hidden"
             aria-hidden="true"></div>

        <!-- Expandable Minimalist Sidebar (hover & click) -->
        <aside @mouseenter="sidebarHovered = true"
               @mouseleave="sidebarHovered = false"
               @click="if (!$event.target.closest('a, button, form')) sidebarPinned = !sidebarPinned"
               :class="[
                   sidebarOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
                   isExpanded ? 'lg:w-64' : 'lg:w-[76px]'
               ]"
               class="fixed inset-y-0 left-0 z-30 w-64 bg-white border-r border-[#EFE4D8] text-[#290F0A] transition-[width,transform] duration-200 ease-out lg:sticky lg:top-0 lg:h-screen flex flex-col shrink-0 select-none overflow-hidden">

            <!-- Brand & Pin Toggle -->
            <div class="h-16 px-4 border-b border-[#F2E9E0] flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="sidebarPinned = !sidebarPinned"
                            :title="sidebarPinned ? 'Kecilkan sidebar' : 'Sematkan sidebar tetap lebar'"
                            class="size-11 shrink-0 rounded-2xl bg-[#F7ECE1] hover:bg-[#EFE0D0] text-[#421B11] flex items-center justify-center transition-colors cursor-pointer">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 3c4.97 0 9 3.58 9 8 0 2.76-1.5 5-4 6H7c-2.5-1-4-3.24-4-6 0-4.42 4.03-8 9-8Z"/>
                            <path d="M8.5 8.5 10 13"/>
                            <path d="M12 7.5v5.5"/>
                            <path d="M15.5 8.5 14 13"/>
                        </svg>
                    </button>
                    <div :class="isExpanded || sidebarOpen ? 'opacity-100' : 'lg:opacity-0'"
                         class="min-w-0 whitespace-nowrap transition-opacity duration-150">
                        <h1 class="font-bold text-[15px] leading-tight text-[#421B11]">Toko Roti MSA</h1>
                        <p class="text-[11px] text-[#8D6E5F]">Panel Admin &amp; Owner</p>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-[#6B3318] text-xl px-1 cursor-pointer">&times;</button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-4 space-y-1.5 text-[14px] overflow-y-auto no-scrollbar">
                @php
                    $menus = [
                        ['route' => 'admin.dashboard', 'label' => 'Dashboard', 'match' => 'admin.dashboard', 'icon' => 'home'],
                        ['route' => 'admin.pesanan.index', 'label' => 'Manajemen Pesanan', 'match' => 'admin.pesanan.*', 'icon' => 'orders'],
                        ['route' => 'admin.kategori.index', 'label' => 'Kategori Roti', 'match' => 'admin.kategori.*', 'icon' => 'folder'],
                        ['route' => 'admin.produk.index', 'label' => 'Produk Roti', 'match' => 'admin.produk.*', 'icon' => 'pastry'],
                        ['route' => 'admin.stok.index', 'label' => 'Stok Harian', 'match' => 'admin.stok.*', 'icon' => 'stock'],
                        ['route' => 'admin.produksi.index', 'label' => 'Manajemen Produksi', 'match' => 'admin.produksi.*', 'icon' => 'kitchen'],
                        ['route' => 'admin.pelanggan.index', 'label' => 'Data Pelanggan', 'match' => 'admin.pelanggan.*', 'icon' => 'customers'],
                        ['route' => 'admin.kasir.index', 'label' => 'Akun Kasir', 'match' => 'admin.kasir.*', 'icon' => 'cashier'],
                        ['route' => 'admin.laporan.index', 'label' => 'Laporan Penjualan', 'match' => 'admin.laporan.*', 'icon' => 'report'],
                    ];
                @endphp

                @foreach($menus as $menu)
                    @php $active = request()->routeIs($menu['match']); @endphp
                    <a href="{{ route($menu['route']) }}"
                       title="{{ $menu['label'] }}"
                       class="flex items-center h-11 rounded-2xl transition-colors duration-150 overflow-hidden {{ $active ? 'bg-[#421B11] text-[#FFF3E7] font-semibold' : 'text-[#6B4E40] hover:bg-[#FAF1E8] hover:text-[#421B11]' }}">
                        <span class="size-11 shrink-0 flex items-center justify-center">
                            @switch($menu['icon'])
                                @case('home')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/>
                                        <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                    </svg>
                                    @break
                                @case('orders')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                                        <path d="M3 6h18"/>
                                        <path d="M16 10a4 4 0 0 1-8 0"/>
                                    </svg>
                                    @break
                                @case('folder')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/>
                                    </svg>
                                    @break
                                @case('pastry')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4.6 13.11 5.79 11.9a4 4 0 0 1 5.66 0l.7.7"/>
                                        <path d="M19.4 13.11 18.21 11.9a4 4 0 0 0-5.66 0l-.7.7"/>
                                        <path d="M12 3a9 9 0 0 1 9 9c0 3.8-2.4 7-6 8.2L12 18l-3 2.2C5.4 19 3 15.8 3 12a9 9 0 0 1 9-9Z"/>
                                    </svg>
                                    @break
                                @case('stock')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                                        <path d="m3.3 7 8.7 5 8.7-5"/>
                                        <path d="M12 22V12"/>
                                    </svg>
                                    @break
                                @case('kitchen')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                                    </svg>
                                    @break
                                @case('customers')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                    </svg>
                                    @break
                                @case('cashier')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                        <circle cx="9" cy="7" r="4"/>
                                        <polyline points="16 11 18 13 22 9"/>
                                    </svg>
                                    @break
                                @case('report')
                                    <svg class="size-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 3v18h18"/>
                                        <path d="M18 17V9"/>
                                        <path d="M13 17V5"/>
                                        <path d="M8 17v-3"/>
                                    </svg>
                                    @break
                            @endswitch
                        </span>
                        <span :class="isExpanded || sidebarOpen ? 'opacity-100' : 'lg:opacity-0'"
                              class="pr-3 whitespace-nowrap transition-opacity duration-150">
                            {{ $menu['label'] }}
                        </span>
                    </a>
                @endforeach
            </nav>

            <!-- Sidebar Footer -->
            <div class="px-4 py-3 border-t border-[#F2E9E0] space-y-1 text-xs shrink-0">
                <a href="{{ route('profile.edit') }}"
                   title="Ubah Kata Sandi"
                   class="flex items-center h-10 rounded-xl text-[#6B4E40] hover:bg-[#FAF1E8] hover:text-[#421B11] transition-colors overflow-hidden">
                    <span class="size-11 shrink-0 flex items-center justify-center">
                        <svg class="size-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <span :class="isExpanded || sidebarOpen ? 'opacity-100' : 'lg:opacity-0'"
                          class="pr-3 whitespace-nowrap font-medium transition-opacity duration-150">
                        Ubah Kata Sandi
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            title="Keluar"
                            class="w-full flex items-center h-10 rounded-xl text-[#C62828] hover:bg-red-50 transition-colors overflow-hidden cursor-pointer">
                        <span class="size-11 shrink-0 flex items-center justify-center">
                            <svg class="size-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                <polyline points="16 17 21 12 16 7"/>
                                <line x1="21" x2="9" y1="12" y2="12"/>
                            </svg>
                        </span>
                        <span :class="isExpanded || sidebarOpen ? 'opacity-100' : 'lg:opacity-0'"
                              class="pr-3 whitespace-nowrap font-semibold transition-opacity duration-150">
                            Keluar
                        </span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-[#EFE4D8] px-6 flex items-center justify-between sticky top-0 z-10">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="sidebarOpen = true"
                            aria-label="Buka menu"
                            class="lg:hidden size-9 rounded-xl bg-[#F7ECE1] text-[#421B11] flex items-center justify-center cursor-pointer">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" x2="20" y1="12" y2="12"/>
                            <line x1="4" x2="20" y1="6" y2="6"/>
                            <line x1="4" x2="20" y1="18" y2="18"/>
                        </svg>
                    </button>

                    <h2 class="text-[16px] font-bold text-[#421B11] truncate">@yield('heading', 'Dashboard Admin')</h2>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline-block text-xs px-3 py-1 rounded-full bg-[#F7ECE1] text-[#6B3318] font-medium">
                        {{ now()->format('d M Y') }}
                    </span>

                    <div class="relative" x-data="{ userMenu: false }">
                        <button type="button"
                                @click="userMenu = !userMenu"
                                @click.outside="userMenu = false"
                                class="relative size-9 rounded-full bg-[#421B11] text-[#FFF3E7] text-xs font-bold flex items-center justify-center cursor-pointer">
                            {{ strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}
                            <span class="absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full bg-[#2F8F64] ring-2 ring-white"></span>
                        </button>

                        <div x-show="userMenu"
                             x-cloak
                             class="absolute right-0 mt-2 w-52 rounded-2xl bg-white border border-[#EFE4D8] p-2 text-xs z-30 shadow-sm">
                            <div class="px-3 py-2 border-b border-[#F2E9E0]">
                                <div class="font-semibold text-[#290F0A] truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-[#8D6E5F] uppercase">{{ auth()->user()->role }}</div>
                            </div>
                            <a href="{{ route('operasional.pos.create') }}" class="block px-3 py-2 mt-1 rounded-xl text-[#421B11] hover:bg-[#FAF1E8] font-medium">
                                Buka POS Kasir
                            </a>
                            <a href="{{ route('profile.edit') }}" class="block px-3 py-2 rounded-xl text-[#421B11] hover:bg-[#FAF1E8]">
                                Ubah Kata Sandi
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-3 py-2 rounded-xl text-[#C62828] hover:bg-red-50 font-medium cursor-pointer">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="p-6 flex-1 space-y-6 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div class="p-4 rounded-xl bg-[#2F8F64]/10 border border-[#2F8F64] text-[#2F8F64] text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="p-4 rounded-xl bg-red-50 border border-red-400 text-red-700 text-sm font-medium">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-xl bg-red-50 border border-red-400 text-red-700 text-sm">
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

    @include('partials.prefetch-progress-bar')
</body>
</html>
