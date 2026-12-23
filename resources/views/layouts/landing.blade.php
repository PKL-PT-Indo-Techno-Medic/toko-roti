<!DOCTYPE html>
<html lang="id">
<head>
    @php
        $toko = \App\Models\PengaturanToko::allCached();
        $namaToko = $toko['nama_toko'] ?? 'Toko Roti Makmur Sejahtera Abadi';
        $alamatToko = $toko['alamat_toko'] ?? '';
        $seoTitle = "{$namaToko} — Roti Segar Panggang Harian & Pesan Pre-Order Online";
        $seoDesc = "Pesan roti manis, roti tawar, pastry, dan bolu segar dipanggang setiap pagi di {$namaToko}. Pesan online mudah, bayar DP via QRIS, ambil di toko atau antar kurir.";
        $baseUrl = (string) (config('app.url') ?: url('/'));
        $canonicalUrl = rtrim($baseUrl, '/').'/';

        // Ambil foto produk pertama yang valid sebagai thumbnail preview WhatsApp/Media Sosial
        $ogImage = asset('images/produk/11.jpg');
        $kandidatProduks = $products ?? $produks ?? [];
        foreach ($kandidatProduks as $item) {
            $isTersedia = is_array($item) ? ($item['is_tersedia'] ?? true) : ($item->is_tersedia ?? true);
            $imgUrl = is_array($item) ? ($item['gambar_url'] ?? '') : ($item->gambar_url ?? '');
            if ($isTersedia && is_string($imgUrl) && (str_starts_with($imgUrl, 'http://') || str_starts_with($imgUrl, 'https://'))) {
                $ogImage = $imgUrl;
                break;
            }
        }
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $seoTitle)</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    {{-- 1. Verifikasi Google Search Console (ekstrak token murni jika env Vercel berisi tag HTML lengkap) --}}
    @php
        $rawGsc = trim((string) (config('services.google.site_verification') ?: ''));
        if (preg_match('/content=["\']([^"\']+)["\']/i', $rawGsc, $gscMatch)) {
            $gscToken = trim($gscMatch[1]);
        } else {
            $gscToken = $rawGsc;
        }
        $gscToken = $gscToken !== '' ? $gscToken : 'ELiO9hMI1M7B5cORqQwEMeGLgEzbK7Yr3FcNSDVUJ-k';
    @endphp
    <meta name="google-site-verification" content="{{ $gscToken }}" />

    {{-- Open Graph (Tampilan kartu pratinjau cantik saat link toko dibagikan ke WhatsApp, Facebook, LinkedIn) --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $namaToko }}">
    <meta property="og:title" content="@yield('title', $seoTitle)">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="Katalog Roti Segar {{ $namaToko }}">

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', $seoTitle)">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    {{-- Structured Data / Schema Markup JSON-LD (Bakery + Product) --}}
    @php
        $schemaProducts = [];
        $schemaIndex = 0;
        foreach ($kandidatProduks as $p) {
            $isTersedia = (bool) (is_array($p) ? ($p['is_tersedia'] ?? true) : ($p->is_tersedia ?? true));
            $stokHarian = (int) (is_array($p) ? ($p['stok_harian'] ?? 0) : ($p->stok_harian ?? 0));
            $bisaPo = (bool) (is_array($p) ? ($p['bisa_dibuat_po'] ?? false) : ($p->bisa_dibuat_po ?? false));

            $availability = 'https://schema.org/OutOfStock';
            if ($isTersedia) {
                if ($stokHarian > 0) {
                    $availability = 'https://schema.org/InStock';
                } elseif ($bisaPo) {
                    $availability = 'https://schema.org/PreOrder';
                }
            }

            $namaProduk = (string) (is_array($p) ? ($p['nama_produk'] ?? '') : ($p->nama_produk ?? ''));
            $deskSingkat = is_array($p) ? ($p['deskripsi_singkat'] ?? '') : ($p->deskripsi_singkat ?? '');
            $deskLengkap = is_array($p) ? ($p['deskripsi_lengkap'] ?? '') : ($p->deskripsi_lengkap ?? '');
            $kategoriNama = is_array($p)
                ? ($p['kategori_nama'] ?? '')
                : ($p->kategori->nama_kategori ?? '');
            $hargaJual = (int) (is_array($p) ? ($p['harga_jual'] ?? 0) : ($p->harga_jual ?? 0));
            $gambarUrl = (string) (is_array($p) ? ($p['gambar_url'] ?? '') : ($p->gambar_url ?? ''));

            if ($namaProduk === '') {
                continue;
            }

            $productNode = [
                '@type'       => 'Product',
                'name'        => $namaProduk,
                'description' => $deskSingkat ?: ($deskLengkap ?: "Roti segar {$namaProduk} dari {$namaToko}."),
                'category'    => ($kategoriNama !== '' && $kategoriNama !== '-') ? $kategoriNama : 'Roti & Bakery',
                'brand'       => [
                    '@type' => 'Brand',
                    'name'  => $namaToko,
                ],
                'offers'      => [
                    '@type'         => 'Offer',
                    'priceCurrency' => 'IDR',
                    'price'         => (string) $hargaJual,
                    'availability'  => $availability,
                    'url'           => $canonicalUrl.'#katalog',
                ],
            ];

            if (str_starts_with($gambarUrl, 'http://') || str_starts_with($gambarUrl, 'https://')) {
                $productNode['image'] = $gambarUrl;
            }

            $schemaIndex++;
            $schemaProducts[] = [
                '@type'    => 'ListItem',
                'position' => $schemaIndex,
                'item'     => $productNode,
            ];
        }

        $bakeryNode = [
            '@type'         => 'Bakery',
            '@id'           => $canonicalUrl.'#bakery',
            'name'          => $namaToko,
            'url'           => $canonicalUrl,
            'image'         => $ogImage,
            'description'   => $seoDesc,
            'priceRange'    => 'Rp10.000 - Rp100.000',
            'servesCuisine' => 'Bakery, Roti, Pastry',
            'address'       => [
                '@type'          => 'PostalAddress',
                'streetAddress'  => $alamatToko ?: 'Indonesia',
                'addressCountry' => 'ID',
            ],
            'openingHoursSpecification' => [
                '@type'     => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens'     => $toko['jam_buka_toko'] ?? '07:00',
                'closes'    => $toko['jam_tutup_toko'] ?? '21:00',
            ],
        ];

        if (! empty($toko['kontak_toko'])) {
            $bakeryNode['telephone'] = $toko['kontak_toko'];
        }

        $structuredData = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                $bakeryNode,
                [
                    '@type'           => 'ItemList',
                    'name'            => "Katalog Produk {$namaToko}",
                    'numberOfItems'   => count($schemaProducts),
                    'itemListElement' => $schemaProducts,
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) !!}
    </script>

    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="alternate icon" href="/favicon.ico">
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
