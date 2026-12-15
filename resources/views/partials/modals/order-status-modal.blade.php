<!-- F.22 Halaman Informasi Status Pesanan Pelanggan (TAMBAHAN SKPL REQ-3.5, REQ-4.3, REQ-4.4, BR-07) -->
<div
    x-show="statusModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="status-modal-title"
    @click.self="closeStatusModal()"
>
    <div
        x-show="statusModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="w-full max-w-[680px] max-h-[92vh] overflow-y-auto bg-white rounded-[24px] shadow-[var(--shadow-modal)] border border-black/10 p-6 sm:p-8 relative"
    >
        <button
            type="button"
            @click="closeStatusModal()"
            aria-label="Tutup cek status pesanan"
            class="absolute top-4 right-4 size-[44px] rounded-full bg-[#f8f8f8] hover:bg-[#eeeeec] text-black inline-flex items-center justify-center text-xl cursor-pointer"
        >
            &times;
        </button>

        <div class="pr-10">
            <h3 id="status-modal-title" class="text-[24px] font-semibold tracking-[-0.5px] text-black">
                Informasi Status Pesanan (F.22)
            </h3>
            <p class="mt-1 text-[14px] text-[#545454]">
                Masukkan nomor invoice Anda untuk melihat progres pemanggangan, pengambilan, dan log notifikasi WhatsApp tanpa membuka data pelanggan lain.
            </p>
        </div>

        <!-- Search Form -->
        <form @submit.prevent="lookupOrderStatus()" class="mt-5 flex flex-col sm:flex-row gap-3">
            <label for="status-invoice-input" class="sr-only">Nomor Invoice</label>
            <input
                id="status-invoice-input"
                type="text"
                x-model="statusSearchCode"
                placeholder="Masukkan Nomor Invoice (mis. INV-20261215-001)"
                class="flex-1 min-h-[48px] px-4 rounded-[100px] bg-[#f8f8f8] border border-black/15 text-[15px] text-black focus:bg-white focus:border-[#421b11]"
            >
            <button
                type="submit"
                :disabled="statusLookupLoading"
                class="min-h-[48px] px-7 rounded-[100px] bg-[#421b11] hover:bg-[#482113] text-white type-control cursor-pointer transition-colors disabled:opacity-60"
            >
                <span x-text="statusLookupLoading ? 'Mencari...' : 'Cek Status'"></span>
            </button>
        </form>

        <!-- Sample Invoice Quick-Pick Chips for Frontend Demo -->
        <div class="mt-3 flex flex-wrap items-center gap-2 text-[12px] text-[#545454]">
            <span>Nomor contoh simulasi:</span>
            <template x-for="code in userRecentInvoiceCodes" :key="'sample-' + code">
                <button
                    type="button"
                    @click="statusSearchCode = code; lookupOrderStatus()"
                    class="min-h-[32px] px-3 rounded-full bg-[#f8f8f8] hover:bg-[#eeeeec] text-[#421b11] font-medium border border-black/10 cursor-pointer"
                    x-text="code"
                ></button>
            </template>
        </div>

        <!-- Error State -->
        <div
            x-show="statusLookupError"
            x-cloak
            role="alert"
            class="mt-5 rounded-[14px] bg-[#fdecea] border border-[#f3b6b2] p-4 text-[14px] text-[#c62828]"
            x-text="statusLookupError"
        ></div>

        <!-- Empty Initial Prompt -->
        <div
            x-show="!statusSearchedOnce && !trackedOrder && !statusLookupError"
            class="mt-6 rounded-[16px] bg-[#f8f8f8] p-6 text-center text-[14px] text-[#545454]"
        >
            Masukkan nomor invoice pada kolom di atas atau pilih salah satu nomor contoh simulasi untuk melihat status pesanan.
        </div>

        <!-- Order Result Card -->
        <template x-if="trackedOrder && !statusLookupLoading">
            <div class="mt-6 space-y-5">
                <div class="rounded-[18px] bg-[#f8f8f8] border border-black/8 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-[12px] text-[#545454]">Nomor Invoice</p>
                            <p class="text-[20px] font-semibold text-black" x-text="trackedOrder.nomor_invoice"></p>
                        </div>
                        <span
                            class="px-3.5 py-1.5 rounded-full text-[13px] font-semibold border"
                            :class="statusBadge(trackedOrder.status_pesanan).badgeClass"
                            x-text="statusBadge(trackedOrder.status_pesanan).label"
                        ></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[14px] pt-2 border-t border-black/10">
                        <div>
                            <p class="text-[#545454]">Tipe &amp; Jadwal</p>
                            <p class="font-medium text-black" x-text="trackedOrder.tipe_pesanan === 'preorder' ? 'Ambil di Toko (' + trackedOrder.waktu_ambil + ')' : 'Antar Kurir'"></p>
                        </div>
                        <div>
                            <p class="text-[#545454]">Total &amp; Metode Bayar</p>
                            <p class="font-medium text-black">
                                <span x-text="formatPrice(trackedOrder.total_harga)"></span>
                                (<span class="uppercase" x-text="trackedOrder.metode_pembayaran"></span>)
                            </p>
                        </div>
                    </div>

                    <!-- Item list -->
                    <div class="pt-2 border-t border-black/10">
                        <p class="text-[13px] font-semibold text-black mb-2">Rincian Item:</p>
                        <ul class="space-y-1 text-[14px] text-[#545454]">
                            <template x-for="item in trackedOrder.items" :key="'tr-' + item.produk_roti_id">
                                <li class="flex justify-between">
                                    <span x-text="item.nama_produk + ' × ' + item.jumlah"></span>
                                    <span class="font-medium text-black tabular-nums" x-text="formatPrice(item.subtotal)"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <!-- WhatsApp Logs -->
                    <div class="pt-2 border-t border-black/10">
                        <p class="text-[13px] font-semibold text-black mb-2">Log Notifikasi WhatsApp:</p>
                        <div class="space-y-2">
                            <template x-for="(log, lIdx) in trackedOrder.whatsapp_logs" :key="'log-' + lIdx">
                                <div class="rounded-[10px] bg-white px-3 py-2 border border-black/8 flex flex-wrap items-center justify-between gap-2 text-[13px]">
                                    <div>
                                        <code class="font-semibold text-[#421b11]" x-text="log.jenis_pesan"></code>
                                        <span class="text-[#545454]" x-text="'ke +' + log.tujuan_nomor"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full bg-[#e7f6ef] text-[#2f8f64] font-semibold text-[12px]" x-text="log.status_kirim"></span>
                                        <span class="text-[12px] text-[#545454]" x-text="log.sent_at"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Feedback after simulation action -->
                <div
                    x-show="statusActionMessage"
                    x-cloak
                    class="rounded-[12px] bg-[#e7f6ef] border border-[#9fd7bd] px-4 py-3 text-[13px] font-medium text-[#2f8f64]"
                    x-text="statusActionMessage"
                ></div>

                <!-- Frontend Simulation Helper Controls (for testing REQ-4.3 & REQ-4.4 / BR-07 without backend) -->
                <div class="rounded-[16px] bg-[#f8fd97]/55 border border-[#421b11]/15 p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-[13px] text-black">
                        <strong>Simulasi Uji Tahap Frontend:</strong>
                        <span>Uji notifikasi Siap Diambil atau pembatalan + pengembalian stok lokal.</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            :disabled="trackedOrder.status_pesanan !== 'diproses'"
                            @click="simulateStatusReady(trackedOrder)"
                            class="min-h-[40px] px-4 rounded-[100px] bg-[#2f8f64] hover:bg-[#257450] disabled:opacity-40 text-white text-[13px] font-semibold cursor-pointer disabled:cursor-not-allowed"
                        >
                            Simulasi Siap Diambil
                        </button>
                        <button
                            type="button"
                            :disabled="trackedOrder.status_pesanan === 'selesai' || trackedOrder.status_pesanan === 'batal'"
                            @click="simulateCancelOrder(trackedOrder)"
                            class="min-h-[40px] px-4 rounded-[100px] bg-[#c62828] hover:bg-[#a31f1f] disabled:opacity-40 text-white text-[13px] font-semibold cursor-pointer disabled:cursor-not-allowed"
                        >
                            Simulasi Batalkan &amp; Pulihkan Stok
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
