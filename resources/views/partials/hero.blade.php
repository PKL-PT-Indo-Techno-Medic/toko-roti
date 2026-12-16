<section
    id="beranda"
    data-hero-section
    class="[perspective:1300px] relative overflow-hidden bg-[#421b11] md:h-[948px] pt-[108px] md:pt-[146px] pb-[48px] md:pb-0"
>
    <!-- Parallax Background Layer (0.3x speed, oversized -20% to +20% to avoid any edge gaps) -->
    <div
        data-hero-parallax="bg"
        class="pointer-events-none select-none absolute inset-x-0 -top-[20%] h-[140%] flex justify-center will-change-transform"
        aria-hidden="true"
    >
        <div class="w-full max-w-[608px] h-full bg-[#482113] relative">
            <div class="absolute inset-0 hero-spotlight-gradient"></div>
        </div>
    </div>

    <!-- Decorative Outline Bakery Icons (intermediate parallax float) -->
    <div
        data-hero-parallax="float"
        class="hidden md:block pointer-events-none select-none absolute left-[4%] xl:left-[146px] top-[285px] w-[112px] lg:w-[148px] h-[112px] lg:h-[148px] z-[2] will-change-transform"
        aria-hidden="true"
    >
        <img src="/assets/figma/icon-bread-outline.svg" alt="" width="148" height="148" class="w-full h-full object-contain">
    </div>

    <div
        data-hero-parallax="float"
        class="hidden md:block pointer-events-none select-none absolute right-[4%] xl:right-[111px] top-[242px] w-[112px] lg:w-[148px] h-[112px] lg:h-[148px] z-[2] will-change-transform"
        aria-hidden="true"
    >
        <img src="/assets/figma/icon-croissant-outline.svg" alt="" width="148" height="148" class="w-full h-full object-contain">
    </div>

    <!-- Desktop Bread Contact Shadow & 3D Croissant Stack (Foreground Parallax) -->
    <div
        data-hero-parallax="shadow"
        class="hidden md:block pointer-events-none select-none absolute bottom-[14px] lg:bottom-[18px] left-1/2 -translate-x-1/2 w-[300px] lg:w-[390px] h-[54px] z-[4]"
        aria-hidden="true"
    >
        <img src="/assets/figma/hero-shadow.svg" alt="" width="344" height="54" class="w-full h-full object-contain scale-115">
    </div>

    <div
        data-hero-parallax="croissant"
        class="hidden md:block pointer-events-none select-none absolute bottom-[26px] lg:bottom-[28px] left-1/2 w-[320px] lg:w-[450px] h-[343px] lg:h-[482px] hero-croissant-pose z-[5] will-change-transform"
    >
        <picture class="w-full h-full block">
            <source srcset="/assets/figma/hero-croissant.webp?v=2" type="image/webp">
            <img
                src="/assets/figma/hero-croissant.png?v=2"
                alt="Tumpukan croissant mentega keemasan panggang segar Toko Roti Makmur Sejahtera Abadi"
                width="460"
                height="493"
                fetchpriority="high"
                decoding="sync"
                class="w-full h-full object-contain"
            >
        </picture>
    </div>

    <!-- Hero Content Foreground (1.0x) -->
    <div data-hero-parallax="fg" class="relative z-10 max-w-[1240px] mx-auto px-5 md:px-10 xl:px-0">
        <!-- Hero/Introduction -->
        <div class="max-w-[980px] mx-auto text-center">
            <h1 class="type-hero-display text-white">
                <span class="block">{{ $bakery['hero']['headline_baris_1'] ?? 'Menghadirkan Senyum,' }}</span>
                <span class="block">{{ $bakery['hero']['headline_baris_2'] ?? 'Dari Setiap Loyang Roti' }}</span>
            </h1>

            <p class="mt-[12px] max-w-[850px] mx-auto type-hero-body text-white/95">
                {{ $bakery['hero']['subtitle'] ?? 'Nikmati Kehangatan, Cita Rasa, dan Tradisi Panggangan Terbaik di Setiap Gigitan.' }}
            </p>

            <div class="mt-[28px] md:mt-[37px] flex flex-wrap items-center justify-center gap-3">
                <a
                    href="#katalog"
                    class="min-h-[54px] min-w-[164px] px-[24px] rounded-[100px] bg-[#f85322] hover:bg-[#e14416] active:scale-[0.99] text-white type-control inline-flex items-center justify-center transition-all"
                >
                    {{ $bakery['hero']['cta_label'] ?? 'Lihat Menu Kami' }}
                </a>
            </div>
        </div>

        <!-- Mobile Croissant Showcase (keeps mobile balanced without overlapping text) -->
        <div class="md:hidden relative mx-auto my-6 w-[280px] h-[300px] flex items-center justify-center">
            <picture class="w-full h-full block">
                <source srcset="/assets/figma/hero-croissant.webp?v=2" type="image/webp">
                <img
                    src="/assets/figma/hero-croissant.png?v=2"
                    alt="Croissant panggang segar Toko Roti Makmur Sejahtera Abadi"
                    width="460"
                    height="493"
                    fetchpriority="high"
                    decoding="sync"
                    class="w-full h-full object-contain drop-shadow-[0_18px_28px_rgba(20,7,3,0.45)]"
                >
            </picture>
        </div>

        <!-- Hero/Lower composition -->
        <div class="mt-4 md:mt-[65px] md:h-[450px] flex flex-col md:flex-row items-start justify-between gap-8">
            <div class="md:pt-[26px] md:w-[230px] lg:w-[340px] relative z-10">
                <p class="type-hero-supporting md:text-[22px] md:leading-[32px] lg:text-[28px] lg:leading-[42px] text-white">
                    <span>{{ $bakery['hero']['supporting_prefix'] ?? 'Membawa Kebahagiaan Lewat' }}</span>
                    <span class="block text-[#fff47b]">{{ $bakery['hero']['supporting_highlight'] ?? 'Roti Hangat Pilihan' }}</span>
                    <span>{{ $bakery['hero']['supporting_suffix'] ?? 'Keluarga Anda' }}</span>
                </p>
            </div>

            <div class="w-full md:w-[240px] lg:w-[292px] relative z-10 bg-black/15 md:bg-transparent rounded-2xl md:rounded-none p-4 md:p-0 border border-white/10 md:border-none">
                <div class="flex flex-wrap items-center gap-[8px]">
                    <span class="type-hero-rating text-white tabular-nums">{{ $bakery['hero']['rating_nilai'] ?? '4.8' }}</span>
                    <img
                        src="/assets/figma/hero-rating-stars.svg"
                        alt="Penilaian 5 bintang pelanggan"
                        width="86"
                        height="18"
                        class="w-[86px] h-[18px] shrink-0"
                    >
                    <span class="type-label-small text-white/95 whitespace-nowrap">
                        {{ $bakery['hero']['rating_jumlah'] ?? '(4.582 Ulasan)' }}
                    </span>
                </div>

                <div class="mt-4 md:mt-[33px] flex flex-col gap-[12px]">
                    <blockquote class="type-body-regular text-white/95">
                        {{ $bakery['hero']['ulasan_kutipan'] ?? '"Roti dan kuenya selalu hangat setiap kali saya pesan! Tempat terbaik untuk camilan sore maupun pesanan acara spesial."' }}
                    </blockquote>
                    <div class="flex items-center gap-[15px]">
                        <span class="w-[28px] h-px bg-[#fff3e7] inline-block" aria-hidden="true"></span>
                        <span class="type-label-small text-[#fff47b]">
                            {{ $bakery['hero']['ulasan_penulis'] ?? 'Daniel K.' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
