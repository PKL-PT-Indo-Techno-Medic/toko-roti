<section
    id="katalog"
    class="scroll-mt-[76px] bg-white pt-[48px] md:pt-[56px] pb-[56px] md:pb-[64px] relative overflow-hidden"
>
    <div class="max-w-[1240px] mx-auto px-5 md:px-10 xl:px-0">
        <h2 class="type-section-heading text-black text-center">
            Roti &amp; Kue Unggulan Kami
        </h2>

        <!-- Controls: Category Chips + Search + Prev/Next Arrows -->
        <div class="mt-[28px] md:mt-[40px] flex flex-col lg:flex-row items-center justify-center gap-4">
            <div
                class="flex flex-wrap items-center justify-center gap-[10px] md:gap-[12px]"
                role="tablist"
                aria-label="Filter kategori roti"
            >
                <template x-for="cat in categories" :key="cat.id">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="(activeCategory === cat.id).toString()"
                        @click="selectCategory(cat.id)"
                        class="h-[46px] px-[20px] rounded-[23px] type-control transition-colors cursor-pointer whitespace-nowrap"
                        :class="activeCategory === cat.id ? 'bg-[#3B1E0E] text-white shadow-sm' : 'bg-[#F5EFEA] hover:bg-[#EAE0D7] text-[#4A2C1D]'"
                        x-text="cat.nama_kategori"
                    ></button>
                </template>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto justify-center">
                <!-- Search Input (TAMBAHAN SKPL F.17) -->
                <div class="relative flex-1 sm:w-[240px]">
                    <label for="catalog-search" class="sr-only">Cari produk roti atau kue</label>
                    <input
                        id="catalog-search"
                        type="search"
                        x-model="searchQuery"
                        @input.debounce.180ms="onSearchInput()"
                        placeholder="Cari roti atau kue..."
                        class="w-full h-[44px] pl-9 pr-8 rounded-[23px] bg-[#f8f8f8] border border-black/10 text-[14px] text-black placeholder:text-[#545454] focus:bg-white focus:border-[#421b11] transition-colors"
                    >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#545454" stroke-width="2" stroke-linecap="round" class="absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m20 20-3.5-3.5"/>
                    </svg>
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        x-cloak
                        @click="searchQuery = ''; onSearchInput()"
                        aria-label="Hapus kata kunci pencarian"
                        class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 rounded-full flex items-center justify-center text-[#545454] hover:text-black cursor-pointer"
                    >
                        &times;
                    </button>
                </div>
            </div>
        </div>

        <!-- Loading State -->
        <div x-show="catalogLoading" x-cloak class="mt-[36px] md:mt-[44px] grid grid-cols-1 md:grid-cols-3 gap-[29px]" aria-live="polite">
            <template x-for="n in 3" :key="n">
                <div class="animate-pulse flex flex-col gap-5">
                    <div class="h-[412px] rounded-[20px] bg-[#f8f8f8] p-7 flex flex-col justify-between items-center">
                        <div class="w-full flex justify-between">
                            <div class="h-6 w-20 rounded-full bg-[#eeeeec]"></div>
                            <div class="h-6 w-24 rounded bg-[#eeeeec]"></div>
                        </div>
                        <div class="w-[220px] h-[200px] rounded-2xl bg-[#eeeeec]"></div>
                        <div class="h-[52px] w-[208px] rounded-[100px] bg-[#eeeeec]"></div>
                    </div>
                    <div class="h-5 w-48 mx-auto rounded bg-[#f8f8f8]"></div>
                    <div class="h-4 w-64 mx-auto rounded bg-[#f8f8f8]"></div>
                </div>
            </template>
        </div>

        <!-- Error State -->
        <div
            x-show="!catalogLoading && catalogError"
            x-cloak
            role="alert"
            class="mt-[36px] md:mt-[44px] rounded-[20px] bg-[#fdecea] border border-[#f3b6b2] p-8 text-center max-w-xl mx-auto"
        >
            <p class="type-card-heading text-[#c62828]">Terjadi Kendala Memuat Katalog</p>
            <p class="mt-2 type-body-regular text-[#545454]" x-text="catalogError"></p>
            <button
                type="button"
                @click="retryCatalogLoad()"
                class="mt-5 min-h-[44px] px-6 rounded-[100px] bg-[#421b11] text-white type-control cursor-pointer hover:bg-[#482113] transition-colors"
            >
                Coba Lagi
            </button>
        </div>

        <!-- Empty State -->
        <div
            x-show="!catalogLoading && !catalogError && filteredProducts.length === 0"
            x-cloak
            class="mt-[36px] md:mt-[44px] rounded-[20px] bg-[#f8f8f8] border border-black/8 p-10 text-center max-w-xl mx-auto"
        >
            <p class="type-card-heading text-black">Roti atau Kue Tidak Ditemukan</p>
            <p class="mt-2 type-body-regular text-[#545454]">
                Tidak ada produk yang cocok dengan filter kategori atau pencarian Anda saat ini.
            </p>
            <button
                type="button"
                @click="clearCatalogFilters()"
                class="mt-5 min-h-[44px] px-6 rounded-[100px] bg-[#f85322] text-white type-control cursor-pointer hover:bg-[#e14416] transition-colors"
            >
                Tampilkan Semua Menu
            </button>
        </div>

        <!-- Horizontal Scroll Track with Left/Right Side Navigation Buttons -->
        <div
            x-show="!catalogLoading && !catalogError && filteredProducts.length > 0"
            class="relative mt-[36px] md:mt-[44px]"
        >
            <button
                type="button"
                @click="slideCatalog(-1)"
                aria-label="Geser katalog ke produk sebelumnya"
                class="absolute left-1 sm:-left-4 md:-left-5 xl:-left-4 min-[1400px]:-left-14 top-[206px] -translate-y-1/2 z-20 size-[44px] rounded-full inline-flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform cursor-pointer"
            >
                <img src="/images/produk/arrow-prev.svg" alt="" width="44" height="44" class="w-[44px] h-[44px]">
            </button>

            <button
                type="button"
                @click="slideCatalog(1)"
                aria-label="Geser katalog ke produk berikutnya"
                class="absolute right-1 sm:-right-4 md:-right-5 xl:-right-4 min-[1400px]:-right-14 top-[206px] -translate-y-1/2 z-20 size-[44px] rounded-full inline-flex items-center justify-center shadow-sm hover:scale-105 active:scale-95 transition-transform cursor-pointer"
            >
                <img src="/images/produk/arrow-next.svg" alt="" width="44" height="44" class="w-[44px] h-[44px]">
            </button>

            <div
                data-catalog-viewport
                class="overflow-x-auto no-scrollbar overscroll-x-contain pb-2 select-none cursor-grab active:cursor-grabbing"
            >
            <div data-catalog-track class="flex flex-nowrap gap-[20px] lg:gap-[29px] items-start w-max">
                <template x-for="(product, idx) in filteredProducts" :key="product.id">
                    <article
                        class="w-[292px] sm:w-[332px] lg:w-[394px] shrink-0 snap-start flex flex-col gap-[20px]"
                    >
                        <div class="bg-[#f8f8f8] rounded-[20px] h-[412px] pt-[24px] pb-[24px] px-[28px] flex flex-col items-center justify-between transition-shadow duration-200 hover:shadow-[var(--shadow-card-hover)]">
                            <!-- Top Meta Row: Availability Status & Price -->
                            <div class="w-full flex items-start justify-between gap-2">
                                <div class="flex flex-col items-start gap-1">
                                    <span
                                        class="inline-flex items-center px-3 py-1 rounded-full text-[12px] font-semibold border"
                                        :class="{
                                            'bg-[#2F8F64]/15 text-[#2F8F64] border-[#2F8F64]/25': productStatus(product) === 'tersedia',
                                            'bg-amber-100 text-amber-800 border-amber-200': productStatus(product) === 'perlu_dibuat',
                                            'bg-[#fdecea] text-[#c62828] border-[#f3b6b2]': productStatus(product) === 'habis'
                                        }"
                                    >
                                        <template x-if="productStatus(product) === 'tersedia'">
                                            <span>Tersedia (Stok: <span x-text="product.stok_harian"></span>)</span>
                                        </template>
                                        <template x-if="productStatus(product) === 'perlu_dibuat'">
                                            <span>Perlu Dibuat &bull; Est. <span x-text="product.estimasi_jam"></span> Jam</span>
                                        </template>
                                        <template x-if="productStatus(product) === 'habis'">
                                            <span>Habis</span>
                                        </template>
                                    </span>
                                    <span
                                        x-show="productStatus(product) === 'tersedia' && product.bisa_dibuat_po"
                                        class="text-[11px] text-[#545454]"
                                    >
                                        &bull; Pesan lebih dari stok? Est. buat <span x-text="product.estimasi_jam"></span> jam
                                    </span>
                                </div>

                                <p class="type-card-heading text-black text-right tabular-nums shrink-0" x-text="formatPrice(product.harga_jual)"></p>
                            </div>

                            <!-- Product Image (Click opens F.18 Detail Produk) -->
                            <button
                                type="button"
                                @click="openProductDetail(product)"
                                :aria-label="'Lihat detail ' + product.nama_produk"
                                class="w-[240px] md:w-[284px] h-[232px] flex items-center justify-center overflow-hidden rounded-xl group cursor-pointer"
                            >
                                <picture class="w-full h-full flex items-center justify-center">
                                    <img
                                        :src="product.gambar_url || product.gambar || product.image"
                                        :alt="product.nama_produk + ' - ' + (product.kategori_nama && product.kategori_nama !== '-' ? product.kategori_nama : 'Roti') + ' ' + @js($namaToko ?? 'Toko Roti Makmur Sejahtera Abadi')"
                                        width="400"
                                        height="300"
                                        loading="lazy"
                                        decoding="async"
                                        class="w-full h-full object-cover rounded-xl transition-transform duration-300 group-hover:scale-105"
                                    >
                                </picture>
                            </button>

                            <!-- Card Action Button (F.19 Add to Cart / REQ-3.1 Disabled when out of stock) -->
                            <div class="w-full flex items-center justify-center gap-2">
                                <button
                                    type="button"
                                    :disabled="!isProductAvailable(product)"
                                    @click="addToCart(product, 1)"
                                    class="min-h-[52px] px-[20px] rounded-full type-control transition-all inline-flex items-center justify-center gap-2"
                                    :class="!isProductAvailable(product)
                                        ? 'w-[208px] bg-[#eeeeec] text-[#545454] opacity-75 cursor-not-allowed'
                                        : 'w-[208px] bg-[#F9571D] hover:bg-[#E04812] text-white font-semibold shadow-sm hover:shadow-md cursor-pointer active:scale-[0.99]'"
                                >
                                    <span x-text="isProductAvailable(product) ? (productStatus(product) === 'perlu_dibuat' ? '+ Keranjang (PO)' : '+ Keranjang') : 'Habis'"></span>
                                    <span
                                        x-show="getCartQty(product.id) > 0"
                                        x-cloak
                                        class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full text-[12px] font-semibold bg-white text-[#F9571D]"
                                        x-text="getCartQty(product.id)"
                                    ></span>
                                </button>
                            </div>
                        </div>

                        <!-- Card Text Details -->
                        <div class="text-center flex flex-col gap-[3px] px-2">
                            <h3 class="m-0">
                                <button
                                    type="button"
                                    @click="openProductDetail(product)"
                                    class="type-card-heading text-black hover:text-[#f85322] transition-colors cursor-pointer"
                                    x-text="product.nama_produk"
                                ></button>
                            </h3>
                            <p class="type-body-regular text-[#545454] line-clamp-2" x-text="product.deskripsi_singkat"></p>
                        </div>
                    </article>
                </template>
            </div>
            </div>
        </div>

        <!-- Catalog Footer Helper Bar -->
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-[13px] text-[#545454]">
            <p>
                Menampilkan <strong class="text-black" x-text="filteredProducts.length"></strong> varian panggangan.
                <span class="hidden md:inline">Geser kartu ke samping atau gunakan tombol panah untuk melihat semua varian.</span>
                <span class="md:hidden">Geser kartu ke samping untuk melihat varian lainnya.</span>
            </p>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    x-show="activeCategory !== 'all' || searchQuery.trim().length > 0"
                    x-cloak
                    @click="clearCatalogFilters()"
                    class="min-h-[36px] px-3 rounded-full bg-[#f8f8f8] hover:bg-[#eeeeec] text-black font-medium cursor-pointer"
                >
                    Reset Filter
                </button>
                <button
                    type="button"
                    @click="openCartDrawer()"
                    :aria-label="'Buka keranjang belanja, ' + cartTotalItems + ' item'"
                    title="Buka Keranjang Belanja"
                    class="relative min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-full bg-[#F5EFEA] hover:bg-[#3B1E0E] text-[#3B1E0E] hover:text-white transition-colors cursor-pointer"
                >
                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="9" cy="20" r="1.5"/>
                        <circle cx="18" cy="20" r="1.5"/>
                        <path d="M2.5 3.5h2.4l2.2 11.2a1.5 1.5 0 0 0 1.5 1.2h9.8a1.5 1.5 0 0 0 1.45-1.15L21.5 7.5H6.2"/>
                    </svg>
                    <span
                        x-show="cartTotalItems > 0"
                        x-cloak
                        x-text="cartTotalItems"
                        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#f85322] text-white text-[11px] leading-none font-bold inline-flex items-center justify-center tabular-nums shadow-sm ring-2 ring-white"
                    ></span>
                </button>
            </div>
        </div>
    </div>
</section>
