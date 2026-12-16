<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'POS Kasir') - Toko Roti Makmur Sejahtera Abadi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', Arial, sans-serif; color: #333333; }
    </style>
</head>
<body class="bg-[#FAF7F4] min-h-screen flex flex-col">
    <!-- Topbar Seragam Coklat Espresso #421B11 (Khusus Layar Lebar POS Kasir) -->
    <header class="bg-[#421B11] text-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div>
                    <h1 class="font-bold text-base leading-tight">Toko Roti Makmur Sejahtera Abadi | POS Kasir</h1>
                    <p class="text-xs text-[#E2C8B2]">Operasional Penjualan & Pre-Order</p>
                </div>
            </div>

            <nav class="flex items-center gap-2 text-xs sm:text-sm">
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('admin.dashboard') }}"
                       class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 font-medium">
                        &larr; Kembali ke Panel Admin
                    </a>
                @endif
                <span class="hidden sm:inline text-[#E2C8B2] px-2">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-red-500/80 hover:bg-red-500 font-medium">
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 flex-1 space-y-5">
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
</body>
</html>