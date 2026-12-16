<header
    class="fixed top-0 inset-x-0 z-40 transition-colors duration-200"
    :class="isScrolled ? 'bg-[#421b11]/95 backdrop-blur-md border-b border-white/10 shadow-md py-3.5' : 'bg-transparent py-[20px] md:py-[25px]'"
>
    <div class="max-w-[1240px] mx-auto px-5 md:px-10 xl:px-0 h-[44px] flex items-center justify-between gap-4">
        <a href="#beranda" class="inline-flex flex-col justify-center shrink-0 min-h-[44px] group focus-visible:rounded-md" aria-label="Toko Roti Makmur Sejahtera Abadi">
            <span class="font-semibold text-[21px] sm:text-[26px] xl:text-[28px] leading-[1.08] tracking-[-0.8px] text-white group-hover:text-[#fff47b] transition-colors">
                {{ $bakery['brand']['nama_singkat'] ?? 'Toko Roti Makmur' }}
            </span>
            <span class="text-[11px] leading-[13px] font-medium tracking-[0.04em] text-[#fff47b]">
                {{ $bakery['brand']['sub_brand'] ?? 'Sejahtera Abadi' }}
            </span>
        </a>

        <nav class="hidden lg:flex items-center gap-[32px] xl:gap-[44px] text-[16px] leading-[20px] font-medium tracking-[-0.25px] text-white" aria-label="Navigasi utama">
            <a href="#beranda" class="min-h-[44px] inline-flex items-center hover:text-[#fff47b] transition-colors">Beranda</a>
            <a href="#katalog" class="min-h-[44px] inline-flex items-center hover:text-[#fff47b] transition-colors">Katalog</a>
            <a href="#keunggulan" class="min-h-[44px] inline-flex items-center hover:text-[#fff47b] transition-colors">Keunggulan</a>
            <a href="#promo" class="min-h-[44px] inline-flex items-center hover:text-[#fff47b] transition-colors">Promo</a>
            <a href="#testimoni" class="min-h-[44px] inline-flex items-center hover:text-[#fff47b] transition-colors">Testimoni</a>
        </nav>

        <div class="flex items-center gap-2 sm:gap-[16px] xl:gap-[22px] shrink-0">
            <button
                type="button"
                @click="openCartDrawer()"
                class="relative min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-full text-white hover:text-[#fff47b] hover:bg-white/10 transition-colors cursor-pointer"
                :aria-label="'Buka keranjang belanja, ' + cartTotalItems + ' item'"
                title="Keranjang Belanja"
            >
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="20" r="1.5"/>
                    <circle cx="18" cy="20" r="1.5"/>
                    <path d="M2.5 3.5h2.4l2.2 11.2a1.5 1.5 0 0 0 1.5 1.2h9.8a1.5 1.5 0 0 0 1.45-1.15L21.5 7.5H6.2"/>
                </svg>
                <span
                    x-show="cartTotalItems > 0"
                    x-cloak
                    x-text="cartTotalItems"
                    class="absolute top-0.5 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[#f85322] text-white text-[11px] leading-none font-bold inline-flex items-center justify-center tabular-nums shadow-sm ring-2 ring-[#421b11]"
                ></span>
            </button>

            <button
                type="button"
                @click="openStatusModal()"
                class="hidden sm:inline-flex items-center justify-center min-h-[44px] px-[20px] rounded-[100px] border border-[#fff47b] text-[#fff3e7] hover:bg-[#fff47b] hover:text-[#421b11] transition-colors text-[16px] leading-[20px] font-medium tracking-[-0.25px] cursor-pointer whitespace-nowrap"
            >
                Cek Pesanan
            </button>

            <button
                type="button"
                @click="mobileMenuOpen = !mobileMenuOpen"
                :aria-expanded="mobileMenuOpen.toString()"
                aria-controls="mobile-nav-drawer"
                aria-label="Buka atau tutup menu navigasi"
                class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-full border border-white/25 text-white hover:border-[#fff47b] hover:text-[#fff47b] transition-colors cursor-pointer"
            >
                <svg x-show="!mobileMenuOpen" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"/>
                </svg>
                <svg x-show="mobileMenuOpen" x-cloak width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6l-12 12"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Panel -->
    <div
        id="mobile-nav-drawer"
        x-show="mobileMenuOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        @click.outside="mobileMenuOpen = false"
        class="lg:hidden mt-3 mx-5 rounded-[20px] bg-[#290f0a] border border-white/15 shadow-2xl p-5"
    >
        <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">
            <a href="#beranda" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Beranda</a>
            <a href="#katalog" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Katalog Roti</a>
            <a href="#keunggulan" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Keunggulan &amp; Proses</a>
            <a href="#promo" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Promo Spesial</a>
            <a href="#testimoni" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Testimoni Pelanggan</a>
            <a href="#pemesanan" @click="mobileMenuOpen = false" class="min-h-[44px] px-3 rounded-xl flex items-center text-[16px] font-medium text-white hover:bg-white/10">Pesan Sekarang</a>
        </nav>

        <div class="mt-4 pt-4 border-t border-white/15 grid grid-cols-2 gap-3">
            <button
                type="button"
                @click="openStatusModal()"
                class="min-h-[44px] px-4 rounded-[100px] border border-[#fff47b] text-[#fff3e7] text-[15px] font-medium cursor-pointer hover:bg-[#fff47b] hover:text-[#421b11] transition-colors"
            >
                Cek Pesanan
            </button>
            <button
                type="button"
                @click="openCheckoutModal()"
                class="min-h-[44px] px-4 rounded-[100px] bg-[#f85322] text-white text-[15px] font-medium cursor-pointer hover:bg-[#e14416] transition-colors"
            >
                Checkout
            </button>
        </div>
    </div>
</header>
