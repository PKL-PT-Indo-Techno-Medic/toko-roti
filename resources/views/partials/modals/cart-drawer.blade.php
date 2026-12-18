<!-- F.19 Form Keranjang Belanja (TAMBAHAN SKPL) -->
<div
    x-show="cartDrawerOpen"
    x-cloak
    class="fixed inset-0 z-50 flex justify-end bg-black/55 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="cart-drawer-title"
    @click.self="closeCartDrawer()"
>
    <div
        x-show="cartDrawerOpen"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="w-full max-w-[460px] h-full bg-white shadow-2xl flex flex-col"
    >
        <!-- Header -->
        <div class="px-6 py-5 border-b border-black/10 flex items-center justify-between bg-[#421b11] text-white">
            <div>
                <h3 id="cart-drawer-title" class="text-[20px] font-semibold tracking-[-0.25px]">
                    Keranjang Belanja
                </h3>
                <p class="text-[13px] text-[#fff47b]">
                    <span x-text="cartTotalItems">0</span> item dipilih
                </p>
            </div>
            <button
                type="button"
                @click="closeCartDrawer()"
                aria-label="Tutup keranjang belanja"
                class="size-[44px] rounded-full bg-white/10 hover:bg-white/20 text-white inline-flex items-center justify-center text-xl cursor-pointer transition-colors"
            >
                &times;
            </button>
        </div>

        <!-- Cart Body -->
        <div class="flex-1 overflow-y-auto no-scrollbar p-6">
            <!-- Empty State -->
            <div x-show="cartDetailedItems.length === 0" class="h-full flex flex-col items-center justify-center text-center py-12">
                <div class="size-20 rounded-full bg-[#f8f8f8] flex items-center justify-center mb-4">
                    <img src="/images/produk/icon-croissant-outline.svg" alt="" class="size-10 invert opacity-40">
                </div>
                <p class="type-card-heading text-black">Keranjang Masih Kosong</p>
                <p class="mt-2 type-body-regular text-[#545454] max-w-xs">
                    Pilih roti, brownies, muffin, atau pastry favorit Anda dari katalog harian kami.
                </p>
                <a
                    href="#katalog"
                    @click="closeCartDrawer()"
                    class="mt-6 min-h-[48px] px-7 rounded-full bg-[#F9571D] hover:bg-[#E04812] text-white font-semibold shadow-sm hover:shadow-md type-control inline-flex items-center justify-center transition-all"
                >
                    Lihat Katalog Roti
                </a>
            </div>

            <!-- Item List -->
            <div x-show="cartDetailedItems.length > 0" class="space-y-4">
                <template x-for="item in cartDetailedItems" :key="'cart-' + item.id">
                    <div class="rounded-[16px] bg-[#f8f8f8] p-4 flex items-center gap-4 border border-black/5">
                        <picture class="size-[72px] rounded-[12px] bg-white p-1.5 shrink-0 flex items-center justify-center">
                            <img
                                :src="item.gambar_url || item.gambar || item.image"
                                :alt="item.alt || item.nama_produk"
                                width="72"
                                height="72"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-cover rounded-lg"
                            >
                        </picture>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-[16px] text-black truncate" x-text="item.nama_produk"></p>
                            <p class="text-[14px] text-[#545454] tabular-nums" x-text="formatPrice(item.harga_jual) + ' / pcs'"></p>
                            <p class="text-[12px] text-[#421b11] mt-0.5">
                                Sisa stok etalase: <span x-text="item.stok_harian"></span>
                                <template x-if="item.qty > item.stok_harian">
                                    <span class="inline-block ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-medium">
                                        (<span x-text="Math.min(item.qty, item.stok_harian)"></span> stok, <span x-text="item.qty - Math.min(item.qty, item.stok_harian)"></span> dibuat &bull; Est. <span x-text="item.estimasi_jam"></span> jam)
                                    </span>
                                </template>
                            </p>

                            <div class="mt-2.5 flex items-center justify-between gap-2">
                                <div class="inline-flex items-center bg-[#F5EFEA] rounded-full p-1 gap-1">
                                    <button
                                        type="button"
                                        @click="updateCartQty(item.id, -1)"
                                        aria-label="Kurangi kuantitas item"
                                        class="w-8 h-8 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm inline-flex items-center justify-center font-semibold cursor-pointer"
                                    >
                                        &minus;
                                    </button>
                                    <span class="min-w-[28px] text-center text-[14px] font-semibold tabular-nums" x-text="item.qty"></span>
                                    <button
                                        type="button"
                                        @click="updateCartQty(item.id, 1)"
                                        :disabled="(!item.bisa_dibuat_po && item.qty >= item.stok_harian) || item.qty >= 100"
                                        aria-label="Tambah kuantitas item"
                                        class="w-8 h-8 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm inline-flex items-center justify-center font-semibold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                                    >
                                        +
                                    </button>
                                </div>

                                <div class="text-right">
                                    <p class="font-semibold text-[15px] text-black tabular-nums" x-text="formatPrice(item.subtotal)"></p>
                                    <button
                                        type="button"
                                        @click="removeFromCart(item.id)"
                                        class="text-[12px] text-[#c62828] hover:underline cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-6 border-t border-black/10 bg-[#f8f8f8] space-y-4">
            <div class="space-y-1.5 text-[15px]">
                <div class="flex items-center justify-between text-[#545454]">
                    <span>Total Item</span>
                    <span class="font-medium text-black tabular-nums" x-text="cartTotalItems + ' item'"></span>
                </div>
                <div class="flex items-center justify-between text-[18px] font-semibold text-black">
                    <span>Total Pembayaran</span>
                    <span class="text-[#f85322] tabular-nums" x-text="formatPrice(cartTotalPrice)"></span>
                </div>
            </div>

            <button
                type="button"
                :disabled="cartDetailedItems.length === 0"
                @click="openCheckoutModal()"
                class="w-full min-h-[54px] px-6 rounded-full bg-[#F9571D] hover:bg-[#E04812] disabled:bg-[#eeeeec] disabled:text-[#545454] text-white font-semibold shadow-sm hover:shadow-md type-control transition-all cursor-pointer disabled:cursor-not-allowed"
            >
                Lanjut ke Checkout
            </button>
        </div>
    </div>
</div>
