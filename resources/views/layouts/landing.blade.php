<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Toko Roti Makmur Sejahtera Abadi — Katalog roti artisan, brownies, muffin, cookies, dan pastry panggang segar setiap hari dengan pemesanan mandiri cepat.">
    <title>@yield('title', 'Toko Roti Makmur Sejahtera Abadi — Roti & Pastry Panggang Segar')</title>
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="/favicon.ico">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('title', 'Toko Roti Makmur Sejahtera Abadi — Roti & Pastry Panggang Segar')">
    <meta property="og:description" content="Katalog roti artisan, brownies, muffin, cookies, dan pastry panggang segar setiap hari dengan pemesanan mandiri cepat.">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, sans-serif; color: #333333; }
    </style>
</head>
<body class="landing-borderless bg-white text-black antialiased selection:bg-[#f85322] selection:text-white">
    <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:px-4 focus:py-2.5 focus:rounded-full focus:bg-[#fafa96] focus:text-black focus:font-semibold">
        Langsung ke konten utama
    </a>

    @yield('content')
</body>
</html>
