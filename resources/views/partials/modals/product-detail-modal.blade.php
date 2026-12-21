<!-- F.18 Form Detail Produk (TAMBAHAN SKPL) -->
<div
    x-show="detailModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/55 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="detail-modal-title"
    @click.self="closeProductDetail()"
>
    <div
        x-show="detailModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="w-full max-w-[740px] max-h-[92vh] overflow-y-auto no-scrollbar bg-white rounded-[24px] shadow-[var(--shadow-modal)] border border-black/8 p-5 sm:p-8 relative"
    >
        <button
            type="button"
            @click="closeProductDetail()"
            aria-label="Tutup detail produk"
            class="absolute top-4 right-4 w-9 h-9 rounded-full bg-[#F5EFEA] hover:bg-[#EAE0D7] text-[#3B1E0E] flex items-center justify-center text-xl font-medium cursor-pointer transition-colors"
        >
            &times;
        </button>

        <template x-if="selectedProduct">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8 items-center">
                <div class="bg-[#f8f8f8] rounded-[20px] p-6 h-[280px] sm:h-[320px] flex items-center justify-center relative">
                    <span
                        class="absolute top-4 left-4 inline-flex items-center px-3 py-1 rounded-full text-[13px] font-semibold border"
                        :class="{
                            'bg-[#2F8F64]/15 text-[#2F8F64] border-[#2F8F64]/25': productStatus(selectedProduct) === 'tersedia',
                            'bg-amber-100 text-amber-800 border-amber-200': productStatus(selectedProduct) === 'perlu_dibuat',
                            'bg-[#fdecea] text-[#c62828] border-[#f3b6b2]': productStatus(selectedProduct) === 'habis'
                        }"
                    >
                        <template x-if="productStatus(selectedProduct) === 'tersedia'">
                            <span>Tersedia (Stok: <span x-text="selectedProduct.stok_harian"></span>)</span>
                        </template>
                        <template x-if="productStatus(selectedProduct) === 'perlu_dibuat'">
                            <span>Perlu Dibuat &bull; Est. <span x-text="selectedProduct.estimasi_jam"></span> Jam</span>
                        </template>
                        <template x-if="productStatus(selectedProduct) === 'habis'">
                            <span>Habis</span>
                        </template>
                    </span>

                    <picture class="contents">
                        <img
                            :src="selectedProduct?.gambar_url || selectedProduct?.gambar || selectedProduct?.image"
                            :alt="selectedProduct?.alt || selectedProduct?.nama_produk"
                            width="284"
                            height="220"
                            loading="lazy"
                            decoding="async"
                            class="w-full h-[220px] object-cover rounded-xl"
                        >
                    </picture>
                </div>

                <div class="flex flex-col gap-3">
                    <span class="inline-flex w-fit px-3 py-1 rounded-full bg-[#eeeeec] text-[13px] font-medium text-[#421b11]" x-text="selectedProduct.kategori_nama"></span>

                    <h3 id="detail-modal-title" class="text-[26px] leading-tight font-semibold tracking-[-0.5px] text-black" x-text="selectedProduct.nama_produk"></h3>

                    <p class="text-[22px] font-semibold text-[#f85322] tabular-nums" x-text="formatPrice(selectedProduct.harga_jual)"></p>

                    <p class="type-body-regular text-[#545454] whitespace-pre-line" x-text="selectedProduct?.deskripsi_lengkap || selectedProduct?.deskripsi_singkat || 'Dipanggang segar setiap pagi.'"></p>

                    <div class="rounded-[12px] bg-[#f8f8f8] p-3.5 text-[14px] text-[#545454] space-y-1">
                        <p><strong class="text-black">Berat bersih:</strong> <span x-text="(selectedProduct.berat_gram || 200) + ' gram'"></span></p>
                        <p><strong class="text-black">Saran saji:</strong> <span x-text="selectedProduct.catatan_saran || 'Nikmati selagi hangat.'"></span></p>
                        <p x-show="selectedProduct.bisa_dibuat_po && (getCartQty(selectedProduct.id) + detailQty) > selectedProduct.stok_harian" class="text-amber-800 font-medium pt-1">
                            Info PO: Sebagian/seluruh pesanan akan dibuatkan segar (estimasi <span x-text="selectedProduct.estimasi_jam"></span> jam).
                        </p>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center bg-[#F5EFEA] rounded-full p-1 gap-1">
                            <button
                                type="button"
                                @click="decrementDetailQty()"
                                :disabled="!isProductAvailable(selectedProduct) || detailQty <= 1"
                                aria-label="Kurangi jumlah"
                                class="w-8 h-8 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm inline-flex items-center justify-center text-lg font-semibold disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                            >
                                &minus;
                            </button>
                            <span class="min-w-[36px] text-center font-semibold text-[16px] tabular-nums" x-text="detailQty"></span>
                            <button
                                type="button"
                                @click="incrementDetailQty()"
                                :disabled="!isProductAvailable(selectedProduct)"
                                aria-label="Tambah jumlah"
                                class="w-8 h-8 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm inline-flex items-center justify-center text-lg font-semibold disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
                            >
                                +
                            </button>
                        </div>

                        <button
                            type="button"
                            :disabled="!isProductAvailable(selectedProduct)"
                            @click="addFromDetail()"
                            class="flex-1 min-h-[48px] px-6 rounded-full type-control inline-flex items-center justify-center transition-all"
                            :class="isProductAvailable(selectedProduct) ? 'bg-[#F9571D] hover:bg-[#E04812] text-white font-semibold shadow-sm hover:shadow-md cursor-pointer' : 'bg-[#eeeeec] text-[#545454] cursor-not-allowed'"
                        >
                            <span x-text="isProductAvailable(selectedProduct) ? 'Tambah ke Keranjang' : 'Habis'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
