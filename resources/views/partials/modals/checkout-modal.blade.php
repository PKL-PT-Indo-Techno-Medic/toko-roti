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
                    Toko Roti Makmur Sejahtera Abadi &bull; Tanpa akun, struk terkirim ke WhatsApp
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
                            <img :src="quick.image" :alt="quick.alt" class="size-10 object-contain shrink-0">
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

                    <!-- Tipe Pesanan (Ambil di Toko vs Kurir) -->
                    <div>
                        <span class="block text-[14px] font-semibold text-black mb-2">
                            Tipe Pesanan <span class="text-[#ea3d2c]">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="checkoutForm.tipe_pesanan = 'preorder'"
                                class="min-h-[54px] px-4 py-3 rounded-[14px] border text-left transition-colors cursor-pointer"
                                :class="checkoutForm.tipe_pesanan === 'preorder' ? 'bg-[#421b11] text-white border-[#421b11]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                <span class="block text-[15px] font-semibold">Ambil di Toko / Pre-order</span>
                                <span class="block text-[12px] opacity-80">Pilih jadwal pengambilan roti</span>
                            </button>
                            <button
                                type="button"
                                @click="checkoutForm.tipe_pesanan = 'kurir'"
                                :disabled="maxEstimasiJam() > 0"
                                class="min-h-[54px] px-4 py-3 rounded-[14px] border text-left transition-colors"
                                :class="maxEstimasiJam() > 0
                                    ? 'bg-[#eeeeec] text-[#545454] border-black/10 opacity-60 cursor-not-allowed'
                                    : (checkoutForm.tipe_pesanan === 'kurir' ? 'bg-[#421b11] text-white border-[#421b11] cursor-pointer' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec] cursor-pointer')"
                            >
                                <span class="block text-[15px] font-semibold">Antar Kurir</span>
                                <span class="block text-[12px] opacity-80" x-text="maxEstimasiJam() > 0 ? 'Khusus item ready stock' : 'Kirim ke alamat pelanggan'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Info Estimasi Otomatis & Conditional Field: Waktu Ambil (Pre-order) -->
                    <div x-show="checkoutForm.tipe_pesanan === 'preorder' || maxEstimasiJam() > 0" class="space-y-2.5">
                        <template x-if="maxEstimasiJam() > 0">
                            <div class="p-3.5 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-900 text-[13px]">
                                <strong>Info Pembuatan:</strong> Keranjang Anda memuat roti yang perlu dibuat terlebih dahulu
                                (estimasi terlama <strong x-text="maxEstimasiJam()"></strong> jam).
                                Waktu pengambilan paling cepat: <strong x-text="minWaktuAmbil().replace('T', ' ')"></strong>.
                            </div>
                        </template>

                        <div>
                            <label for="co-waktu" class="block text-[14px] font-semibold text-black mb-1.5">
                                Waktu Pengambilan <span class="text-[#ea3d2c]">*</span>
                            </label>
                            <input
                                id="co-waktu"
                                type="datetime-local"
                                :min="minWaktuAmbil()"
                                x-model="checkoutForm.waktu_ambil"
                                class="w-full min-h-[46px] px-4 rounded-[12px] bg-[#f8f8f8] border text-[15px] text-black focus:bg-white transition-colors"
                                :class="checkoutErrors.waktu_ambil ? 'border-[#c62828]' : 'border-black/15 focus:border-[#421b11]'"
                            >
                            <p class="text-[12px] text-[#545454] mt-1">
                                Jam operasional pengambilan toko: <span x-text="storeSettings.jam_buka"></span> &ndash; <span x-text="storeSettings.jam_tutup"></span> WIB.
                            </p>
                            <p x-show="checkoutErrors.waktu_ambil" class="mt-1 text-[13px] text-[#c62828]" x-text="checkoutErrors.waktu_ambil"></p>
                        </div>
                    </div>

                    <!-- Conditional Field: Alamat Pengiriman (Kurir) -->
                    <div x-show="checkoutForm.tipe_pesanan === 'kurir'" x-cloak>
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

                    <!-- Metode Pembayaran (SKPL REQ-5.1: Tunai, QRIS, Transfer) -->
                    <div>
                        <span class="block text-[14px] font-semibold text-black mb-2">
                            Metode Pembayaran <span class="text-[#ea3d2c]">*</span>
                        </span>
                        <div class="grid grid-cols-3 gap-2.5">
                            <button
                                type="button"
                                @click="onPaymentMethodChange('tunai')"
                                class="min-h-[46px] px-3 rounded-[12px] border text-[14px] font-semibold transition-colors cursor-pointer"
                                :class="checkoutForm.metode_pembayaran === 'tunai' ? 'bg-[#f85322] text-white border-[#f85322]' : 'bg-[#f8f8f8] text-black border-black/15 hover:bg-[#eeeeec]'"
                            >
                                Tunai
                            </button>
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
                                Transfer
                            </button>
                        </div>

                        <!-- Nominal & Kembalian Simulation (REQ-5.2 & REQ-5.3) -->
                        <div x-show="checkoutForm.metode_pembayaran === 'tunai'" class="mt-3 p-3.5 rounded-[12px] bg-[#f8f8f8] border border-black/10 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="co-nominal" class="text-[13px] font-semibold text-black">Nominal Uang Tunai (Simulasi)</label>
                                <div class="flex gap-1.5">
                                    <button type="button" @click="setCashPreset(cartTotalPrice)" class="px-2.5 py-1 rounded-full bg-white border border-black/15 text-[12px] font-medium hover:bg-[#eeeeec] cursor-pointer">Uang Pas</button>
                                    <button type="button" @click="setCashPreset(Math.ceil((cartTotalPrice + 1) / 50000) * 50000)" class="px-2.5 py-1 rounded-full bg-white border border-black/15 text-[12px] font-medium hover:bg-[#eeeeec] cursor-pointer">Bulatkan 50rb</button>
                                </div>
                            </div>
                            <input
                                id="co-nominal"
                                type="number"
                                min="0"
                                step="1000"
                                x-model="checkoutForm.nominal_bayar"
                                class="w-full min-h-[44px] px-3.5 rounded-[10px] bg-white border text-[15px] tabular-nums"
                                :class="checkoutErrors.nominal_bayar ? 'border-[#c62828]' : 'border-black/15'"
                            >
                            <p class="text-[13px] text-[#545454] flex justify-between">
                                <span>Estimasi Kembalian:</span>
                                <strong class="text-black tabular-nums" x-text="formatPrice(computedKembalian)"></strong>
                            </p>
                            <p x-show="checkoutErrors.nominal_bayar" class="text-[13px] text-[#c62828]" x-text="checkoutErrors.nominal_bayar"></p>
                        </div>

                        <p x-show="checkoutForm.metode_pembayaran !== 'tunai'" class="mt-2 text-[12px] text-[#545454]">
                            Pembayaran <strong class="uppercase" x-text="checkoutForm.metode_pembayaran"></strong> dicatat tepat sesuai total tagihan (kembalian Rp 0).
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
