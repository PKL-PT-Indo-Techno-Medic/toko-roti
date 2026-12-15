<!-- F.21 Halaman Invoice Pesanan & Simulasi Log WhatsApp (TAMBAHAN SKPL) -->
<div
    x-show="invoiceModalOpen"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-black/60 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="invoice-modal-title"
    @click.self="closeInvoiceModal()"
>
    <div
        x-show="invoiceModalOpen"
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
            @click="closeInvoiceModal()"
            aria-label="Tutup invoice pesanan"
            class="print:hidden absolute top-4 right-4 size-[44px] rounded-full bg-[#f8f8f8] hover:bg-[#eeeeec] text-black inline-flex items-center justify-center text-xl cursor-pointer"
        >
            &times;
        </button>

        <template x-if="activeInvoice">
            <div class="space-y-6">
                <div class="flex flex-wrap items-start justify-between gap-4 pr-10">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#e7f6ef] text-[#2f8f64] text-[13px] font-semibold">
                            Pesanan Berhasil Dicatat (Simulasi Lokal)
                        </span>
                        <h3 id="invoice-modal-title" class="mt-2 text-[24px] font-semibold tracking-[-0.5px] text-black">
                            Invoice <span class="text-[#f85322]" x-text="activeInvoice.nomor_invoice"></span>
                        </h3>
                        <p class="text-[13px] text-[#545454]" x-text="'Toko Roti Makmur Sejahtera Abadi • ' + activeInvoice.created_at"></p>
                    </div>

                    <span
                        class="inline-flex px-3.5 py-1.5 rounded-full text-[13px] font-semibold border"
                        :class="statusBadge(activeInvoice.status_pesanan).badgeClass"
                        x-text="statusBadge(activeInvoice.status_pesanan).label"
                    ></span>
                </div>

                <!-- Customer & Pickup Summary -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-[16px] bg-[#f8f8f8] p-4 text-[14px]">
                    <div class="space-y-1">
                        <p class="text-[#545454]">Pelanggan</p>
                        <p class="font-semibold text-black" x-text="activeInvoice.pelanggan.nama"></p>
                        <p class="text-[#421b11]" x-text="'WhatsApp: +' + activeInvoice.pelanggan.no_whatsapp"></p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-[#545454]">Pengambilan / Pengiriman</p>
                        <p class="font-semibold text-black" x-text="activeInvoice.tipe_pesanan === 'preorder' ? 'Ambil di Toko (Pre-order)' : 'Antar Kurir'"></p>
                        <p class="text-[#545454]" x-text="activeInvoice.tipe_pesanan === 'preorder' ? 'Waktu ambil: ' + activeInvoice.waktu_ambil : activeInvoice.pelanggan.alamat"></p>
                    </div>
                </div>

                <!-- Item Table -->
                <div class="border border-black/10 rounded-[16px] overflow-hidden">
                    <table class="w-full text-left text-[14px]">
                        <thead class="bg-[#f8f8f8] text-[#545454]">
                            <tr>
                                <th class="py-3 px-4 font-semibold">Menu Roti / Kue</th>
                                <th class="py-3 px-3 font-semibold text-center">Jml</th>
                                <th class="py-3 px-4 font-semibold text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-black/8">
                            <template x-for="item in activeInvoice.items" :key="'inv-' + item.produk_roti_id">
                                <tr>
                                    <td class="py-3 px-4">
                                        <p class="font-medium text-black" x-text="item.nama_produk"></p>
                                        <p class="text-[12px] text-[#545454]" x-text="formatPrice(item.harga_satuan) + ' / pcs'"></p>
                                    </td>
                                    <td class="py-3 px-3 text-center tabular-nums" x-text="item.jumlah"></td>
                                    <td class="py-3 px-4 text-right font-semibold tabular-nums" x-text="formatPrice(item.subtotal)"></td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="bg-[#f8f8f8] border-t border-black/10 text-[14px]">
                            <tr>
                                <td colspan="2" class="py-2.5 px-4 text-[#545454]">Metode Pembayaran (<span class="uppercase font-semibold" x-text="activeInvoice.metode_pembayaran"></span>)</td>
                                <td class="py-2.5 px-4 text-right font-medium tabular-nums" x-text="formatPrice(activeInvoice.nominal_bayar)"></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="py-2 px-4 text-[#545454]">Kembalian</td>
                                <td class="py-2 px-4 text-right font-medium tabular-nums" x-text="formatPrice(activeInvoice.kembalian)"></td>
                            </tr>
                            <tr class="text-[16px] font-semibold text-black">
                                <td colspan="2" class="py-3 px-4">Total Tagihan</td>
                                <td class="py-3 px-4 text-right text-[#f85322] tabular-nums" x-text="formatPrice(activeInvoice.total_harga)"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Simulasi Log Antrean WhatsApp (REQ-4.2 & REQ-4.5) -->
                <div class="rounded-[16px] bg-[#421b11] text-[#fff3e7] p-4 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold text-[#fff47b]">Simulasi Notifikasi Struk WhatsApp (Queue Worker)</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#2f8f64] text-white text-[12px] font-semibold">terkirim</span>
                    </div>
                    <p class="text-[13px] text-[#fff3e7]/90">
                        Struk pembelian (<code class="text-[#fff47b]">struk_pembelian</code>) dijadwalkan ke nomor
                        <strong x-text="'+' + activeInvoice.pelanggan.no_whatsapp"></strong> dengan nomor invoice
                        <strong x-text="activeInvoice.nomor_invoice"></strong>.
                    </p>
                    <p x-show="waRetryNotice" x-cloak class="text-[12px] text-[#fff47b]" x-text="waRetryNotice"></p>
                </div>

                <!-- Actions -->
                <div class="print:hidden flex flex-wrap items-center justify-end gap-3 pt-1">
                    <button
                        type="button"
                        @click="simulateWaRetry(activeInvoice)"
                        class="min-h-[44px] px-4 rounded-[100px] border border-black/15 hover:bg-[#f8f8f8] text-[14px] font-medium cursor-pointer"
                    >
                        Simulasi Kirim Ulang WA
                    </button>
                    <button
                        type="button"
                        @click="printInvoice()"
                        class="min-h-[44px] px-5 rounded-[100px] border border-[#421b11] text-[#421b11] hover:bg-[#421b11] hover:text-white text-[14px] font-semibold cursor-pointer transition-colors"
                    >
                        Cetak Struk / Invoice
                    </button>
                    <button
                        type="button"
                        @click="openTrackFromInvoice()"
                        class="min-h-[48px] px-6 rounded-[100px] bg-[#f85322] hover:bg-[#e14416] text-white type-control cursor-pointer transition-colors"
                    >
                        Lacak Status Pesanan
                    </button>
                </div>
            </div>
        </template>
    </div>
</div>
