import categoriesData from '@data/categories.json';
import productsData from '@data/products.json';
import productAssets from '@data/product-assets.json';
import bakeryData from '@data/bakery.json';
import sampleOrdersData from '@data/sample-orders.json';
import { initScrollEffects, refreshScrollEffects, scrollCatalogByStep, scrollToChefStage } from './scroll-effects';

const STORAGE_KEYS = {
    CART: 'trmsa_cart_v1',
    STOCK: 'trmsa_stock_v1',
    ORDERS: 'trmsa_orders_v1',
};

function loadJson(key, fallback) {
    try {
        const raw = window.localStorage.getItem(key);
        if (!raw) return fallback;
        return JSON.parse(raw);
    } catch {
        return fallback;
    }
}

function saveJson(key, value) {
    try {
        window.localStorage.setItem(key, JSON.stringify(value));
    } catch {
        // Ignore storage quota errors in private mode
    }
}

export function formatRupiah(amount) {
    const num = Number(amount) || 0;
    return 'Rp ' + num.toLocaleString('id-ID');
}

export function normalizeWhatsappNumber(input) {
    const digits = String(input || '').replace(/\D/g, '');
    if (!digits) return '';
    if (digits.startsWith('62')) return digits;
    if (digits.startsWith('0')) return '62' + digits.slice(1);
    if (digits.startsWith('8')) return '62' + digits;
    return digits;
}

export function isValidWhatsappNumber(input) {
    const normalized = normalizeWhatsappNumber(input);
    return /^628[1-9][0-9]{7,12}$/.test(normalized);
}

export function statusMeta(status) {
    switch (status) {
        case 'diproses':
            return {
                label: 'Diproses (Pending / Baking)',
                short: 'Diproses',
                badgeClass: 'bg-[#fff4db] text-[#8a5200] border-[#f2d084]',
            };
        case 'siap_diambil':
            return {
                label: 'Siap Diambil (Ready)',
                short: 'Siap Diambil',
                badgeClass: 'bg-[#e7f6ef] text-[#2f8f64] border-[#9fd7bd]',
            };
        case 'selesai':
            return {
                label: 'Selesai (Completed)',
                short: 'Selesai',
                badgeClass: 'bg-[#eeeeec] text-[#1f1f1f] border-[#d0d0cb]',
            };
        case 'batal':
            return {
                label: 'Dibatalkan (Cancelled)',
                short: 'Dibatalkan',
                badgeClass: 'bg-[#fdecea] text-[#c62828] border-[#f3b6b2]',
            };
        default:
            return {
                label: status || '-',
                short: status || '-',
                badgeClass: 'bg-[#eeeeec] text-[#545454] border-[#d0d0cb]',
            };
    }
}

export function registerBakeryStore(Alpine) {
    Alpine.data('bakeryApp', () => ({
        brand: bakeryData.brand,
        hero: bakeryData.hero,
        keunggulanTahap: bakeryData.keunggulan_tahap,
        promosi: bakeryData.promosi,
        testimoni: bakeryData.testimoni,
        orderCta: bakeryData.order_cta,

        categories: categoriesData.filter((c) => !c.deleted_at),
        products: [],
        orders: [],
        cart: [],

        // UI State
        isScrolled: false,
        mobileMenuOpen: false,
        activeCategory: 'all',
        searchQuery: '',
        catalogLoading: false,
        catalogError: '',
        catalogSlideIndex: 0,

        // Pinned 3-stage state
        activeChefStage: 0,
        isDesktopPinned: false,

        // Testimonial carousel state
        activeTestimonial: 0,

        // Modal / Drawer states
        detailModalOpen: false,
        selectedProduct: null,
        detailQty: 1,

        cartDrawerOpen: false,

        checkoutModalOpen: false,
        checkoutLoading: false,
        checkoutError: '',
        checkoutSuccessMessage: '',
        checkoutForm: {
            nama: '',
            no_whatsapp: '',
            tipe_pesanan: 'preorder',
            waktu_ambil: '',
            alamat: '',
            metode_pembayaran: 'qris',
            nominal_bayar: '',
            catatan: '',
        },
        checkoutErrors: {},

        invoiceModalOpen: false,
        activeInvoice: null,
        waRetryNotice: '',

        statusModalOpen: false,
        statusSearchCode: '',
        statusLookupLoading: false,
        statusLookupError: '',
        statusSearchedOnce: false,
        trackedOrder: null,
        statusActionMessage: '',

        toastMessage: '',
        toastType: 'success',
        toastTimer: null,

        scrollCleanup: null,
        lastFocusedElement: null,

        init() {
            // Hydrate products with persisted local stock simulation
            const savedStock = loadJson(STORAGE_KEYS.STOCK, {});
            this.products = productsData
                .filter((p) => !p.deleted_at)
                .map((p) => {
                    const asset = productAssets[String(p.id)] || {};
                    const stok = Object.prototype.hasOwnProperty.call(savedStock, p.id)
                        ? Number(savedStock[p.id])
                        : Number(p.stok_harian);
                    return {
                        ...p,
                        stok_harian: Math.max(0, stok),
                        image: this.webpSrc(asset.image || '/assets/figma/product-sourdough-bread.webp'),
                        alt: asset.alt || p.nama_produk,
                    };
                });

            // Hydrate cart (sanitized against current stock)
            const savedCart = loadJson(STORAGE_KEYS.CART, []);
            this.cart = Array.isArray(savedCart)
                ? savedCart
                      .map((item) => {
                          const prod = this.products.find((p) => p.id === item.id);
                          if (!prod || !prod.is_tersedia || prod.stok_harian <= 0) return null;
                          return {
                              id: prod.id,
                              qty: Math.min(Math.max(1, Number(item.qty) || 1), prod.stok_harian),
                          };
                      })
                      .filter(Boolean)
                : [];
            saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate orders (sample orders + any user-placed simulated orders)
            const savedOrders = loadJson(STORAGE_KEYS.ORDERS, null);
            this.orders = Array.isArray(savedOrders) && savedOrders.length > 0
                ? savedOrders
                : JSON.parse(JSON.stringify(sampleOrdersData));
            saveJson(STORAGE_KEYS.ORDERS, this.orders);

            this.resetDefaultPickupTime();

            // Sticky navbar state
            const onScroll = () => {
                this.isScrolled = window.scrollY > 36;
            };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });

            // Global Escape handler for modals & mobile drawer
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (this.detailModalOpen) this.closeProductDetail();
                    else if (this.checkoutModalOpen) this.closeCheckoutModal();
                    else if (this.invoiceModalOpen) this.closeInvoiceModal();
                    else if (this.statusModalOpen) this.closeStatusModal();
                    else if (this.cartDrawerOpen) this.closeCartDrawer();
                    else if (this.mobileMenuOpen) this.mobileMenuOpen = false;
                }
            });

            // Initialize GSAP ScrollTrigger after DOM & Alpine initial render
            this.$nextTick(() => {
                this.scrollCleanup = initScrollEffects({
                    onStageChange: (idx) => {
                        this.activeChefStage = idx;
                    },
                    onDesktopModeChange: (isDesktop) => {
                        this.isDesktopPinned = isDesktop;
                    },
                });
            });
        },

        destroy() {
            if (typeof this.scrollCleanup === 'function') {
                this.scrollCleanup();
            }
        },

        // Computed getters
        get filteredProducts() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.products.filter((p) => {
                const matchCat = this.activeCategory === 'all' || Number(p.kategori_id) === Number(this.activeCategory);
                const matchQuery =
                    !q ||
                    p.nama_produk.toLowerCase().includes(q) ||
                    p.deskripsi_singkat.toLowerCase().includes(q) ||
                    p.kategori_nama.toLowerCase().includes(q);
                return matchCat && matchQuery;
            });
        },

        get currentChefStage() {
            return this.keunggulanTahap[this.activeChefStage] || this.keunggulanTahap[0];
        },

        get currentTestimonial() {
            return this.testimoni[this.activeTestimonial] || this.testimoni[0];
        },

        get cartDetailedItems() {
            return this.cart
                .map((entry) => {
                    const product = this.products.find((p) => p.id === entry.id);
                    if (!product) return null;
                    return {
                        ...product,
                        qty: entry.qty,
                        subtotal: product.harga_jual * entry.qty,
                    };
                })
                .filter(Boolean);
        },

        get cartTotalItems() {
            return this.cart.reduce((sum, item) => sum + item.qty, 0);
        },

        get cartTotalFormattedCount() {
            const count = this.cartTotalItems;
            return count < 10 ? '0' + count : String(count);
        },

        get cartTotalPrice() {
            return this.cartDetailedItems.reduce((sum, item) => sum + item.subtotal, 0);
        },

        get normalizedWhatsappPreview() {
            return normalizeWhatsappNumber(this.checkoutForm.no_whatsapp);
        },

        get computedNominalBayar() {
            if (this.checkoutForm.metode_pembayaran !== 'tunai') {
                return this.cartTotalPrice;
            }
            const parsed = Number(String(this.checkoutForm.nominal_bayar || '').replace(/\D/g, ''));
            return Number.isFinite(parsed) ? parsed : 0;
        },

        get computedKembalian() {
            if (this.checkoutForm.metode_pembayaran !== 'tunai') return 0;
            return Math.max(0, this.computedNominalBayar - this.cartTotalPrice);
        },

        get userRecentInvoiceCodes() {
            const defaultIds = new Set(sampleOrdersData.map((o) => o.nomor_invoice));
            const custom = this.orders
                .filter((o) => !defaultIds.has(o.nomor_invoice))
                .slice(0, 2)
                .map((o) => o.nomor_invoice);
            return [...custom, ...sampleOrdersData.map((o) => o.nomor_invoice)];
        },

        // Formatters
        formatPrice(val) {
            return formatRupiah(val);
        },

        statusBadge(status) {
            return statusMeta(status);
        },

        isProductAvailable(product) {
            return Boolean(product && product.is_tersedia && Number(product.stok_harian) > 0);
        },

        getCartQty(productId) {
            const found = this.cart.find((item) => item.id === productId);
            return found ? found.qty : 0;
        },

        showToast(message, type = 'success') {
            this.toastMessage = message;
            this.toastType = type;
            if (this.toastTimer) clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.toastMessage = '';
            }, 3400);
        },

        // Catalog filter & navigation
        selectCategory(catId) {
            this.activeCategory = catId;
            this.catalogError = '';
            this.catalogLoading = true;
            setTimeout(() => {
                this.catalogLoading = false;
                this.$nextTick(() => refreshScrollEffects());
            }, 140);
        },

        onSearchInput() {
            this.catalogError = '';
            this.$nextTick(() => refreshScrollEffects());
        },

        clearCatalogFilters() {
            this.activeCategory = 'all';
            this.searchQuery = '';
            this.catalogError = '';
            this.$nextTick(() => refreshScrollEffects());
        },

        triggerCatalogErrorSimulation() {
            this.catalogError = 'Gagal memuat katalog sementara (simulasi error lokal). Klik Coba Lagi untuk memulihkan.';
        },

        retryCatalogLoad() {
            this.catalogError = '';
            this.catalogLoading = true;
            setTimeout(() => {
                this.catalogLoading = false;
                this.$nextTick(() => refreshScrollEffects());
            }, 250);
        },

        slideCatalog(direction) {
            scrollCatalogByStep(direction);
        },

        selectChefStage(idx) {
            this.activeChefStage = idx;
            scrollToChefStage(idx);
        },

        // Testimonial controls
        prevTestimonial() {
            this.activeTestimonial = (this.activeTestimonial - 1 + this.testimoni.length) % this.testimoni.length;
        },

        nextTestimonial() {
            this.activeTestimonial = (this.activeTestimonial + 1) % this.testimoni.length;
        },

        // Promo actions
        handlePromoAction(promo) {
            if (promo.action === 'filter-all') {
                this.activeCategory = 'all';
                this.searchQuery = '';
                document.getElementById('katalog')?.scrollIntoView({ behavior: 'smooth' });
            } else if (promo.action === 'open-preorder') {
                this.checkoutForm.tipe_pesanan = 'preorder';
                this.openCheckoutModal();
            } else {
                this.openCheckoutModal();
            }
        },

        // F.18 Product Detail Modal
        openProductDetail(product) {
            this.lastFocusedElement = document.activeElement;
            this.selectedProduct = product;
            this.detailQty = 1;
            this.detailModalOpen = true;
        },

        closeProductDetail() {
            this.detailModalOpen = false;
            this.selectedProduct = null;
            this.restoreFocus();
        },

        incrementDetailQty() {
            if (!this.selectedProduct) return;
            const remaining = Math.max(0, this.selectedProduct.stok_harian - this.getCartQty(this.selectedProduct.id));
            if (this.detailQty < remaining) {
                this.detailQty++;
            } else {
                this.showToast(`Maksimal sisa stok yang tersedia: ${this.selectedProduct.stok_harian} pcs`, 'error');
            }
        },

        decrementDetailQty() {
            if (this.detailQty > 1) this.detailQty--;
        },

        // Cart Actions (F.19 + REQ-3.1)
        addToCart(product, quantity = 1) {
            if (!this.isProductAvailable(product)) {
                this.showToast(`${product.nama_produk} sedang habis dan tidak dapat ditambahkan.`, 'error');
                return false;
            }
            const existing = this.cart.find((item) => item.id === product.id);
            const currentQty = existing ? existing.qty : 0;
            const nextQty = currentQty + quantity;
            if (nextQty > product.stok_harian) {
                this.showToast(
                    `Jumlah melebihi sisa stok harian ${product.nama_produk} (${product.stok_harian} tersedia).`,
                    'error'
                );
                return false;
            }
            if (existing) {
                existing.qty = nextQty;
            } else {
                this.cart.push({ id: product.id, qty: quantity });
            }
            saveJson(STORAGE_KEYS.CART, this.cart);
            this.showToast(`${product.nama_produk} (+${quantity}) ditambahkan ke keranjang.`, 'success');
            return true;
        },

        addFromDetail() {
            if (!this.selectedProduct) return;
            const ok = this.addToCart(this.selectedProduct, this.detailQty);
            if (ok) {
                this.closeProductDetail();
            }
        },

        updateCartQty(productId, delta) {
            const entry = this.cart.find((item) => item.id === productId);
            const product = this.products.find((p) => p.id === productId);
            if (!entry || !product) return;

            const next = entry.qty + delta;
            if (next <= 0) {
                this.removeFromCart(productId);
                return;
            }
            if (next > product.stok_harian) {
                this.showToast(`Stok harian ${product.nama_produk} tersisa ${product.stok_harian} unit.`, 'error');
                return;
            }
            entry.qty = next;
            saveJson(STORAGE_KEYS.CART, this.cart);
        },

        removeFromCart(productId) {
            this.cart = this.cart.filter((item) => item.id !== productId);
            saveJson(STORAGE_KEYS.CART, this.cart);
        },

        openCartDrawer() {
            this.lastFocusedElement = document.activeElement;
            this.mobileMenuOpen = false;
            this.cartDrawerOpen = true;
        },

        closeCartDrawer() {
            this.cartDrawerOpen = false;
            this.restoreFocus();
        },

        // F.20 Checkout Modal
        resetDefaultPickupTime() {
            const now = new Date();
            now.setHours(now.getHours() + 2);
            now.setMinutes(0, 0, 0);
            const pad = (n) => String(n).padStart(2, '0');
            const formatted = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
            if (!this.checkoutForm.waktu_ambil) {
                this.checkoutForm.waktu_ambil = formatted;
            }
        },

        openCheckoutModal() {
            this.lastFocusedElement = document.activeElement;
            this.cartDrawerOpen = false;
            this.mobileMenuOpen = false;
            this.checkoutError = '';
            this.checkoutErrors = {};
            this.resetDefaultPickupTime();
            if (this.checkoutForm.metode_pembayaran === 'tunai' && !this.checkoutForm.nominal_bayar) {
                this.checkoutForm.nominal_bayar = String(this.cartTotalPrice || '');
            }
            this.checkoutModalOpen = true;
        },

        closeCheckoutModal() {
            this.checkoutModalOpen = false;
            this.restoreFocus();
        },

        onPaymentMethodChange(method) {
            this.checkoutForm.metode_pembayaran = method;
            if (method === 'tunai') {
                this.checkoutForm.nominal_bayar = String(this.cartTotalPrice || '');
            }
            delete this.checkoutErrors.nominal_bayar;
        },

        setCashPreset(amount) {
            this.checkoutForm.nominal_bayar = String(amount);
            delete this.checkoutErrors.nominal_bayar;
        },

        validateCheckout() {
            const errors = {};
            const f = this.checkoutForm;

            if (this.cartDetailedItems.length === 0) {
                errors.cart = 'Keranjang masih kosong. Pilih minimal satu produk roti terlebih dahulu.';
            }

            if (!f.nama || f.nama.trim().length < 2) {
                errors.nama = 'Nama lengkap wajib diisi (minimal 2 karakter).';
            }

            if (!f.no_whatsapp || !isValidWhatsappNumber(f.no_whatsapp)) {
                errors.no_whatsapp = 'Masukkan nomor WhatsApp Indonesia yang valid (contoh: 081234567890 atau 6281234567890).';
            }

            if (!['preorder', 'kurir'].includes(f.tipe_pesanan)) {
                errors.tipe_pesanan = 'Pilih tipe pesanan yang tersedia.';
            }

            if (f.tipe_pesanan === 'preorder') {
                if (!f.waktu_ambil) {
                    errors.waktu_ambil = 'Waktu pengambilan di toko wajib diisi untuk pesanan Ambil di Toko / Pre-order.';
                } else {
                    const picked = new Date(f.waktu_ambil);
                    if (Number.isNaN(picked.getTime())) {
                        errors.waktu_ambil = 'Format waktu pengambilan tidak valid.';
                    }
                }
            }

            if (f.tipe_pesanan === 'kurir') {
                if (!f.alamat || f.alamat.trim().length < 10) {
                    errors.alamat = 'Alamat pengiriman lengkap wajib diisi (minimal 10 karakter) untuk layanan kurir.';
                }
            }

            if (!['tunai', 'qris', 'transfer'].includes(f.metode_pembayaran)) {
                errors.metode_pembayaran = 'Pilih metode pembayaran Tunai, QRIS, atau Transfer.';
            }

            if (f.metode_pembayaran === 'tunai') {
                if (this.computedNominalBayar < this.cartTotalPrice) {
                    errors.nominal_bayar = `Nominal bayar tunai minimal ${formatRupiah(this.cartTotalPrice)}.`;
                }
            }

            this.checkoutErrors = errors;
            return Object.keys(errors).length === 0;
        },

        submitCheckout() {
            this.checkoutError = '';
            if (!this.validateCheckout()) {
                this.checkoutError = 'Periksa kembali kolom yang bertanda merah sebelum melanjutkan.';
                return;
            }

            this.checkoutLoading = true;

            // Simulate atomic DB transaction + row-level stock lock check (REQ-3.3 & REQ-3.4)
            setTimeout(() => {
                const detailed = this.cartDetailedItems;
                for (const item of detailed) {
                    const liveProd = this.products.find((p) => p.id === item.id);
                    if (!liveProd || !liveProd.is_tersedia || item.qty > liveProd.stok_harian) {
                        // Rollback: nothing is mutated
                        this.checkoutLoading = false;
                        this.checkoutError = `Rollback Transaksi: Stok "${item.nama_produk}" tidak mencukupi (tersisa ${liveProd ? liveProd.stok_harian : 0}). Kurangi jumlah atau hapus item.`;
                        return;
                    }
                }

                // Atomic stock deduction in local state
                const stockSnapshot = loadJson(STORAGE_KEYS.STOCK, {});
                for (const item of detailed) {
                    const liveProd = this.products.find((p) => p.id === item.id);
                    liveProd.stok_harian = Math.max(0, liveProd.stok_harian - item.qty);
                    stockSnapshot[liveProd.id] = liveProd.stok_harian;
                }
                saveJson(STORAGE_KEYS.STOCK, stockSnapshot);

                // Create invoice & transaction record (F.21)
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                const dateStamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}`;
                const seq = String(this.orders.length + 1).padStart(3, '0');
                const invoiceNo = `INV-${dateStamp}-${seq}`;
                const normalizedWa = normalizeWhatsappNumber(this.checkoutForm.no_whatsapp);
                const totalHarga = this.cartTotalPrice;
                const nominalBayar = this.computedNominalBayar;
                const kembalian = this.computedKembalian;

                const newOrder = {
                    id: Date.now(),
                    nomor_invoice: invoiceNo,
                    pelanggan: {
                        id: Date.now() + 1,
                        nama: this.checkoutForm.nama.trim(),
                        no_whatsapp: normalizedWa,
                        alamat: this.checkoutForm.tipe_pesanan === 'kurir' ? this.checkoutForm.alamat.trim() : '',
                    },
                    tipe_pesanan: this.checkoutForm.tipe_pesanan,
                    status_pesanan: 'diproses',
                    metode_pembayaran: this.checkoutForm.metode_pembayaran,
                    waktu_ambil:
                        this.checkoutForm.tipe_pesanan === 'preorder'
                            ? this.checkoutForm.waktu_ambil.replace('T', ' ')
                            : null,
                    catatan: this.checkoutForm.catatan.trim(),
                    total_item: this.cartTotalItems,
                    total_harga: totalHarga,
                    nominal_bayar: nominalBayar,
                    kembalian: kembalian,
                    stock_restored: false,
                    created_at: `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`,
                    items: detailed.map((item) => ({
                        produk_roti_id: item.id,
                        nama_produk: item.nama_produk,
                        jumlah: item.qty,
                        harga_satuan: item.harga_jual,
                        subtotal: item.subtotal,
                    })),
                    whatsapp_logs: [
                        {
                            jenis_pesan: 'struk_pembelian',
                            tujuan_nomor: normalizedWa,
                            status_kirim: 'terkirim',
                            jumlah_percobaan: 1,
                            sent_at: `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`,
                        },
                    ],
                };

                this.orders.unshift(newOrder);
                saveJson(STORAGE_KEYS.ORDERS, this.orders);

                this.cart = [];
                saveJson(STORAGE_KEYS.CART, this.cart);

                this.checkoutLoading = false;
                this.checkoutModalOpen = false;
                this.activeInvoice = newOrder;
                this.waRetryNotice = '';
                this.invoiceModalOpen = true;
                this.showToast(`Pesanan ${invoiceNo} berhasil dicatat!`, 'success');
            }, 420);
        },

        closeInvoiceModal() {
            this.invoiceModalOpen = false;
            this.restoreFocus();
        },

        simulateWaRetry(order) {
            if (!order || !Array.isArray(order.whatsapp_logs) || order.whatsapp_logs.length === 0) return;
            const lastLog = order.whatsapp_logs[order.whatsapp_logs.length - 1];
            lastLog.jumlah_percobaan = (lastLog.jumlah_percobaan || 1) + 1;
            lastLog.status_kirim = 'terkirim';
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            lastLog.sent_at = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            saveJson(STORAGE_KEYS.ORDERS, this.orders);
            this.waRetryNotice = `Simulasi Queue Worker: pesan ke +${lastLog.tujuan_nomor} berhasil dikirim ulang (percobaan ke-${lastLog.jumlah_percobaan}).`;
        },

        printInvoice() {
            window.print();
        },

        openTrackFromInvoice() {
            if (!this.activeInvoice) return;
            const code = this.activeInvoice.nomor_invoice;
            this.invoiceModalOpen = false;
            this.openStatusModal(code);
        },

        // F.22 Order Status Tracking Modal
        openStatusModal(prefillCode = '') {
            this.lastFocusedElement = document.activeElement;
            this.mobileMenuOpen = false;
            this.statusModalOpen = true;
            this.statusActionMessage = '';
            this.statusLookupError = '';
            if (prefillCode) {
                this.statusSearchCode = prefillCode;
                this.lookupOrderStatus();
            }
        },

        closeStatusModal() {
            this.statusModalOpen = false;
            this.restoreFocus();
        },

        lookupOrderStatus() {
            const code = this.statusSearchCode.trim().toUpperCase();
            this.statusLookupError = '';
            this.statusActionMessage = '';

            if (!code) {
                this.statusLookupError = 'Masukkan nomor invoice terlebih dahulu (contoh: INV-20261215-001).';
                this.trackedOrder = null;
                return;
            }

            this.statusLookupLoading = true;
            this.statusSearchedOnce = true;

            setTimeout(() => {
                const found = this.orders.find((o) => o.nomor_invoice.toUpperCase() === code);
                this.statusLookupLoading = false;
                if (!found) {
                    this.trackedOrder = null;
                    this.statusLookupError = `Pesanan dengan nomor "${code}" tidak ditemukan. Periksa kembali nomor invoice Anda.`;
                    return;
                }
                this.trackedOrder = found;
            }, 220);
        },

        simulateStatusReady(order) {
            if (!order || order.status_pesanan === 'selesai' || order.status_pesanan === 'batal') return;
            order.status_pesanan = 'siap_diambil';
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            const ts = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            order.whatsapp_logs = order.whatsapp_logs || [];
            order.whatsapp_logs.push({
                jenis_pesan: 'notif_siap_ambil',
                tujuan_nomor: order.pelanggan.no_whatsapp,
                status_kirim: 'terkirim',
                jumlah_percobaan: 1,
                sent_at: ts,
            });
            saveJson(STORAGE_KEYS.ORDERS, this.orders);
            this.statusActionMessage = `Status diperbarui menjadi Siap Diambil & simulasi pesan notif_siap_ambil dikirim ke +${order.pelanggan.no_whatsapp}.`;
        },

        simulateCancelOrder(order) {
            if (!order || order.status_pesanan === 'selesai' || order.status_pesanan === 'batal') return;
            order.status_pesanan = 'batal';
            if (!order.stock_restored) {
                const stockSnapshot = loadJson(STORAGE_KEYS.STOCK, {});
                for (const item of order.items || []) {
                    const liveProd = this.products.find((p) => p.id === item.produk_roti_id);
                    if (liveProd) {
                        liveProd.stok_harian += Number(item.jumlah) || 0;
                        stockSnapshot[liveProd.id] = liveProd.stok_harian;
                    }
                }
                order.stock_restored = true;
                saveJson(STORAGE_KEYS.STOCK, stockSnapshot);
            }
            saveJson(STORAGE_KEYS.ORDERS, this.orders);
            this.statusActionMessage = 'Pesanan dibatalkan dan stok harian dikembalikan satu kali (BR-07 & REQ-4.4).';
        },

        resetLocalSimulation() {
            window.localStorage.removeItem(STORAGE_KEYS.CART);
            window.localStorage.removeItem(STORAGE_KEYS.STOCK);
            window.localStorage.removeItem(STORAGE_KEYS.ORDERS);
            window.location.reload();
        },

        restoreFocus() {
            const el = this.lastFocusedElement;
            this.lastFocusedElement = null;
            if (el && typeof el.focus === 'function') {
                this.$nextTick(() => el.focus());
            }
        },

        webpSrc(path) {
            if (!path || typeof path !== 'string') return '';
            return path.endsWith('.png') ? path.replace(/\.png$/i, '.webp') : path;
        },
    }));
}
