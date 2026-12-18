<!-- F.20 Form Checkout Mandiri Tanpa Akun (TAMBAHAN SKPL REQ-3.2, 3.3, 3.4, 4.1, 5.1-5.3) -->
<div
    x-show="checkoutModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="checkout-modal-title"
    @click.self="closeCheckoutModal()"
>
    <div
        x-show="checkoutModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="w-full max-w-[820px] max-h-[92vh] overflow-y-auto no-scrollbar bg-white rounded-[24px] shadow-[var(--shadow-modal)] border border-black/10"
    >
        <!-- Header -->
        <div class="sticky top-0 z-10 bg-[#421b11] text-white px-6 py-4 flex items-center justify-between">
            <div>
                <h3 id="checkout-modal-title" class="text-[20px] font-semibold tracking-[-0.25px]">
                    Checkout Pemesanan Mandiri
                </h3>
                <p class="text-[13px] text-[#fff47b]">
                    Toko Roti Makmur Sejahtera Abadi — Struk terkirim ke WhatsApp
                </p>
            </div>
            <button
                type="button"
                @click="closeCheckoutModal()"
                aria-label="Tutup form checkout"
                class="size-[44px] rounded-full bg-white/10 hover:bg-white/20 text-white inline-flex items-center justify-center text-xl cursor-pointer"
            >
                &times;
            </button>
        </div>

        <form method="POST" action="{{ route('publik.checkout.store') }}" @submit.prevent="submitCheckout()" novalidate class="p-6 sm:p-8 space-y-6">
            @csrf
            <!-- Global Form Error / Rollback Alert (REQ-3.4) -->
            <div
                x-show="checkoutError"
                x-cloak
                role="alert"
                class="rounded-[14px] bg-[#fdecea] border border-[#f3b6b2] p-4 text-[14px] text-[#c62828] font-medium"
                x-text="checkoutError"
            ></div>

            <!-- Empty Cart Notice with Quick-Add Helper inside Checkout -->
            <div x-show="cartDetailedItems.length === 0" class="rounded-[16px] bg-[#f8f8f8] border border-black/10 p-5">
                <p class="font-semibold text-black text-[16px]">Keranjang Anda masih kosong</p>
                <p class="text-[14px] text-[#545454] mt-1">
                    Tambahkan roti cepat di bawah ini atau kembali ke katalog untuk memilih varian lengkap.
                </p>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <template x-for="quick in products.filter(p => isProductAvailable(p)).slice(0, 3)" :key="'quick-' + quick.id">
                        <button
                            type="button"
                            @click="addToCart(quick, 1)"
                            class="min-h-[44px] p-3 rounded-[12px] bg-white border border-black/10 hover:border-[#f85322] text-left flex items-center gap-3 cursor-pointer transition-colors"
                        >
                            <img :src="quick.gambar_url || quick.gambar || quick.image" :alt="quick.alt || quick.nama_produk" width="40" height="40" loading="lazy" decoding="async" class="w-10 h-10 rounded-lg object-cover shrink-0">
                            <div class="min-w-0">
                                <p class="text-[13px] font-semibold text-black truncate" x-text="quick.nama_produk"></p>
                                <p class="text-[12px] text-[#f85322] font-medium" x-text="'+ ' + formatPrice(quick.harga_jual)"></p>
                            </div>
                        </button>
                    </template>
                </div>
                <p x-show="checkoutErrors.cart" class="mt-2 text-[13px] text-[#c62828]" x-text="checkoutErrors.cart"></p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left Column: Customer Data & Order Method -->
                <div class="lg:col-span-7 space-y-5">
                    <div>
                        <label for="co-nama" class="block text-[14px] font-semibold text-black mb-1.5">
                            Nama Pelanggan <span class="text-[#ea3d2c]">*</span>
                        </label>
                        <input
                            id="co-nama"
                            type="text"
                            x-model="checkoutForm.nama"
                            placeholder="Contoh: Budi Santoso"
                            class="w-full min-h-[46px] px-4 rounded-[12px] bg-[#f8f8f8] border text-[15px] text-black focus:bg-white transition-colors"
                            :class="checkoutErrors.nama ? 'border-[#c62828]' : 'border-black/15 focus:border-[#421b11]'"
                        >
                        <p x-show="checkoutErrors.nama" class="mt-1 text-[13px] text-[#c62828]" x-text="checkoutErrors.nama"></p>
                    </div>

                    <div>
                        <label for="co-wa" class="block text-[14px] font-semibold text-black mb-1.5">
                            Nomor WhatsApp Aktif <span class="text-[#ea3d2c]">*</span>
                        </label>
                        <input
                            id="co-wa"
                            type="tel"
                            x-model="checkoutForm.no_whatsapp"
                            placeholder="081234567890"
                            class="w-full min-h-[46px] px-4 rounded-[12px] bg-[#f8f8f8] border text-[15px] text-black focus:bg-white transition-colors"
                            :class="checkoutErrors.no_whatsapp ? 'border-[#c62828]' : 'border-black/15 focus:border-[#421b11]'"
                        >
                        <p class="mt-1 text-[12px] text-[#545454]" x-show="!checkoutErrors.no_whatsapp">
                            Format otomatis dinormalisasi ke standar internasional:
                            <strong class="text-[#421b11]" x-text="normalizedWhatsappPreview ? '+' + normalizedWhatsappPreview : '628xxxxxxxxxx'"></strong>
                        </p>
                        <p x-show="checkoutErrors.no_whatsapp" class="mt-1 text-[13px] text-[#c62828]" x-text="checkoutErrors.no_whatsapp"></p>
                    </div>

                    <!-- Metode Penerimaan (Ambil di Toko vs Diantar Kurir) -->
                    <div>
                        <span class="block text-[14px] font-semibold text-black mb-2">
                            Metode Penerimaan <span class="text-[#ea3d2c]">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="checkoutForm.metode_pengiriman = 'ambil_toko'"
                                class="min-h-[54px] px-4 py-3 rounded-[14px] border text-left transition-colors cursor-pointer"
                                :class="checkoutForm.metode_pengiriman === 'ambil_toko' ? 'bg-[#421b11] text-white border-[#421b11]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                <span class="block text-[15px] font-semibold">Ambil di Toko</span>
                                <span class="block text-[12px] opacity-80">Jadwal siap dikonfirmasi kasir via WA</span>
                            </button>
                            <button
                                type="button"
                                @click="checkoutForm.metode_pengiriman = 'diantar'"
                                class="min-h-[54px] px-4 py-3 rounded-[14px] border text-left transition-colors cursor-pointer"
                                :class="checkoutForm.metode_pengiriman === 'diantar' ? 'bg-[#421b11] text-white border-[#421b11]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                <span class="block text-[15px] font-semibold">Diantar Kurir</span>
                                <span class="block text-[12px] opacity-80">Kirim langsung ke alamat Anda</span>
                            </button>
                        </div>
                    </div>

                    <!-- Info Estimasi Ramah (Tanpa Blocker Input Tanggal/Jam) -->
                    <div class="p-3.5 rounded-[12px] bg-[#F7ECE1] border border-[#DFC6AD] text-[#421B11] text-[13px] space-y-1">
                        <p>
                            Estimasi siap/pengantaran akan langsung dikonfirmasi oleh Kasir kami melalui WhatsApp setelah pesanan dibuat.
                        </p>
                        <template x-if="maxEstimasiJam() > 0">
                            <p class="text-[12px] text-[#7A553E]">
                                <strong>Catatan Dapur:</strong> Keranjang Anda memuat item dibuat segar (estimasi awal sekitar <strong x-text="maxEstimasiJam()"></strong> jam).
                            </p>
                        </template>
                    </div>

                    <!-- Conditional Field: Alamat Pengiriman (Khusus Diantar Kurir) -->
                    <div x-show="checkoutForm.metode_pengiriman === 'diantar'" x-cloak>
                        <label for="co-alamat" class="block text-[14px] font-semibold text-black mb-1.5">
                            Alamat Pengiriman Lengkap <span class="text-[#ea3d2c]">*</span>
                        </label>
                        <textarea
                            id="co-alamat"
                            rows="3"
                            x-model="checkoutForm.alamat"
                            placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, dan patokan lokasi..."
                            class="w-full p-3.5 rounded-[12px] bg-[#f8f8f8] border text-[15px] text-black focus:bg-white transition-colors"
                            :class="checkoutErrors.alamat ? 'border-[#c62828]' : 'border-black/15 focus:border-[#421b11]'"
                        ></textarea>
                        <p x-show="checkoutErrors.alamat" class="mt-1 text-[13px] text-[#c62828]" x-text="checkoutErrors.alamat"></p>
                    </div>

                    <!-- Metode Pembayaran Online (Hanya QRIS & Transfer Bank) -->
                    <div>
                        <span class="block text-[14px] font-semibold text-black mb-2">
                            Metode Pembayaran DP <span class="text-[#ea3d2c]">*</span>
                        </span>
                        <div class="grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                @click="onPaymentMethodChange('qris')"
                                class="min-h-[46px] px-3 rounded-[12px] border text-[14px] font-semibold transition-colors cursor-pointer"
                                :class="checkoutForm.metode_pembayaran === 'qris' ? 'bg-[#f85322] text-white border-[#f85322]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                QRIS
                            </button>
                            <button
                                type="button"
                                @click="onPaymentMethodChange('transfer')"
                                class="min-h-[46px] px-3 rounded-[12px] border text-[14px] font-semibold transition-colors cursor-pointer"
                                :class="checkoutForm.metode_pembayaran === 'transfer' ? 'bg-[#f85322] text-white border-[#f85322]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                Transfer Bank
                            </button>
                        </div>

                        <p class="mt-2 text-[12px] text-[#545454]">
                            Pembayaran online menggunakan <strong class="uppercase" x-text="checkoutForm.metode_pembayaran === 'qris' ? 'QRIS' : 'Transfer Bank'"></strong> untuk DP. Sisa tagihan dapat dilunasi saat pengambilan/pengantaran.
                        </p>
                    </div>

                    <div>
                        <label for="co-catatan" class="block text-[14px] font-semibold text-black mb-1.5">
                            Catatan Pesanan (Opsional)
                        </label>
                        <textarea
                            id="co-catatan"
                            name="catatan"
                            rows="2"
                            x-model="checkoutForm.catatan"
                            placeholder="Contoh: Tambah tulisan selamat ulang tahun, jangan pakai kacang..."
                            class="w-full p-3.5 rounded-[12px] bg-[#f8f8f8] border border-black/15 focus:border-[#421b11] text-[14px] text-black focus:bg-white transition-colors"
                        ></textarea>
                    </div>
                </div>

                <!-- Right Column: Summary & Submit -->
                <div class="lg:col-span-5">
                    <div class="rounded-[20px] bg-[#f8f8f8] border border-black/8 p-5 space-y-4 sticky top-20">
                        <h4 class="type-card-heading text-black">Ringkasan Pesanan</h4>

                        <div class="max-h-[220px] overflow-y-auto no-scrollbar divide-y divide-black/10 pr-1">
                            <template x-for="item in cartDetailedItems" :key="'sum-' + item.id">
                                <div class="py-2.5 flex items-center justify-between gap-2 text-[14px]">
                                    <div class="min-w-0">
                                        <p class="font-medium text-black truncate" x-text="item.nama_produk"></p>
                                        <p class="text-[12px] text-[#545454]" x-text="item.qty + ' x ' + formatPrice(item.harga_jual)"></p>
                                    </div>
                                    <span class="font-semibold text-black tabular-nums shrink-0" x-text="formatPrice(item.subtotal)"></span>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-black/10 space-y-2 text-[14px]">
                            <div class="flex justify-between text-[#545454]">
                                <span>Total Item</span>
                                <span class="font-medium text-black tabular-nums" x-text="cartTotalItems + ' item'"></span>
                            </div>
                            <div class="flex justify-between text-[18px] font-semibold text-black">
                                <span>Total Harga</span>
                                <span class="text-[#f85322] tabular-nums" x-text="formatPrice(cartTotalPrice)"></span>
                            </div>
                        </div>

                        @php $persenDp = \App\Models\PengaturanToko::persenDp(); @endphp
                        <div class="p-4 rounded-xl bg-[#F7ECE1] border border-[#DFC6AD] space-y-1 text-sm">
                            <div class="flex justify-between">
                                <span>Total Pesanan</span>
                                <strong x-text="'Rp ' + Number(cartTotalPrice).toLocaleString('id-ID')"></strong>
                            </div>
                            <div class="flex justify-between text-[#6B3318]">
                                <span>Wajib Bayar DP ({{ $persenDp }}%)</span>
                                <strong x-text="'Rp ' + Math.round(cartTotalPrice * {{ $persenDp }} / 100).toLocaleString('id-ID')"></strong>
                            </div>
                            <div class="flex justify-between text-xs text-gray-600 border-t border-[#DFC6AD] pt-1">
                                <span>Sisa Tagihan Saat Pengambilan</span>
                                <span x-text="'Rp ' + (cartTotalPrice - Math.round(cartTotalPrice * {{ $persenDp }} / 100)).toLocaleString('id-ID')"></span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="checkoutLoading"
                            class="w-full min-h-[54px] px-6 rounded-[100px] bg-[#f85322] hover:bg-[#e14416] disabled:opacity-65 text-white type-control inline-flex items-center justify-center gap-2 transition-colors cursor-pointer disabled:cursor-wait"
                        >
                            <svg x-show="checkoutLoading" x-cloak class="animate-spin size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/>
                                <path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                            <span x-text="checkoutLoading ? 'Memvalidasi Stok & Membuat Invoice...' : 'Pesan & Bayar DP'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
