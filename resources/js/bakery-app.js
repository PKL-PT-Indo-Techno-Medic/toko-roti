import categoriesData from '@data/categories.json';
import productsData from '@data/products.json';
import productAssets from '@data/product-assets.json';
import bakeryData from '@data/bakery.json';
import sampleOrdersData from '@data/sample-orders.json';
import { initScrollEffects, refreshScrollEffects, scrollCatalogByStep, scrollToChefStage } from './scroll-effects';

const STORAGE_KEYS = {
    CART: 'trmsa_cart_v1',
    CHECKOUT_DRAFT: 'trmsa_checkout_draft_v1',
    STOCK: 'trmsa_stock_v1',
    ORDERS: 'trmsa_orders_v1',
};

function normalizeCatalogProduct(p, defaultEstimasiJam) {
    const resolvedImage = p.gambar_url || p.gambar || p.image || '/images/produk/4.jpg';
    return {
        ...p,
        stok_harian: Math.max(0, Number(p.stok_harian) || 0),
        harga_jual: Number(p.harga_jual) || 0,
        estimasi_jam: Number(p.estimasi_jam) || defaultEstimasiJam,
        bisa_dibuat_po: p.bisa_dibuat_po !== undefined ? Boolean(p.bisa_dibuat_po) : true,
        gambar_url: resolvedImage,
        image: resolvedImage,
        alt: p.alt || p.nama_produk,
    };
}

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
    const initialData = typeof window !== 'undefined' ? window.__BAKERY_INITIAL_DATA__ || null : null;

    Alpine.data('bakeryApp', () => ({
        brand: bakeryData.brand,
        hero: bakeryData.hero,
        keunggulanTahap: bakeryData.keunggulan_tahap,
        promosi: bakeryData.promosi,
        testimoni: bakeryData.testimoni,
        orderCta: bakeryData.order_cta,

        categories: Array.isArray(initialData?.categories)
            ? initialData.categories
            : categoriesData.filter((c) => !c.deleted_at),
        storeSettings: {
            jam_buka: initialData?.storeSettings?.jam_buka || '07:00',
            jam_tutup: initialData?.storeSettings?.jam_tutup || '21:00',
            estimasi_default_jam: Number(initialData?.storeSettings?.estimasi_default_jam) || 5,
        },
        products: [],
        recentInvoiceCodes: Array.isArray(initialData?.recentInvoiceCodes)
            ? initialData.recentInvoiceCodes
            : sampleOrdersData.map((o) => o.nomor_invoice),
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
            metode_pengiriman: 'ambil_toko',
            alamat: '',
            metode_pembayaran: 'qris',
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
            if (Array.isArray(initialData?.products)) {
                this.products = initialData.products.map((p) =>
                    normalizeCatalogProduct(p, this.storeSettings.estimasi_default_jam)
                );
            } else {
                const savedStock = loadJson(STORAGE_KEYS.STOCK, {});
                this.products = productsData
                    .filter((p) => !p.deleted_at)
                    .map((p) => {
                        const asset = productAssets[String(p.id)] || {};
                        const stok = Object.prototype.hasOwnProperty.call(savedStock, p.id)
                            ? Number(savedStock[p.id])
                            : Number(p.stok_harian);
                        const resolvedImage = this.webpSrc(asset.image || '/images/produk/4.jpg');
                        return {
                            ...p,
                            stok_harian: Math.max(0, stok),
                            estimasi_jam: Number(p.estimasi_jam_buat) || this.storeSettings.estimasi_default_jam,
                            bisa_dibuat_po: p.bisa_dibuat_po !== undefined ? Boolean(p.bisa_dibuat_po) : true,
                            gambar_url: resolvedImage,
                            image: resolvedImage,
                            alt: asset.alt || p.nama_produk,
                        };
                    });
            }

            // Hydrate cart (sanitized against availability & PO setting)
            const savedCart = loadJson(STORAGE_KEYS.CART, []);
            this.cart = Array.isArray(savedCart)
                ? savedCart
                      .map((item) => {
                          const prod = this.products.find(
                              (p) => Number(p.id) === Number(item.id || item.produk_roti_id)
                          );
                          if (!prod || !this.isProductAvailable(prod)) return null;
                          const rawQty = Math.max(1, Number(item.qty) || 1);
                          const qty = prod.bisa_dibuat_po
                              ? Math.min(rawQty, 100)
                              : Math.min(rawQty, prod.stok_harian);
                          return {
                              id: prod.id,
                              qty,
                              gambar_url: prod.gambar_url || item.gambar_url || item.gambar || '',
                          };
                      })
                      .filter(Boolean)
                : [];
            saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }

            // Hydrate cart
            if (!initialData) {
                const savedOrders = loadJson(STORAGE_KEYS.ORDERS, null);
                this.orders = Array.isArray(savedOrders) && savedOrders.length > 0
                    ? savedOrders
                    : JSON.parse(JSON.stringify(sampleOrdersData));
            }

            // Default initial setup without forcing pickup datetime input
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
                    const product = this.products.find(
                        (p) => Number(p.id) === Number(entry.id || entry.produk_roti_id)
                    );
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
            return this.recentInvoiceCodes;
        },

        // Formatters
        formatPrice(val) {
            return formatRupiah(val);
        },

        statusBadge(status) {
            return statusMeta(status);
        },

        waStatusClass(status) {
            switch (status) {
                case 'terkirim':
                    return 'bg-[#e7f6ef] text-[#2f8f64]';
                case 'gagal':
                    return 'bg-[#fdecea] text-[#c62828]';
                default:
                    return 'bg-[#fff4db] text-[#9a5b00]';
            }
        },

        productStatus(product) {
            if (!product || !product.is_tersedia) return 'habis';
            if (Number(product.stok_harian) > 0) return 'tersedia';
            return product.bisa_dibuat_po ? 'perlu_dibuat' : 'habis';
        },

        isProductAvailable(product) {
            return this.productStatus(product) !== 'habis';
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

        async retryCatalogLoad() {
            this.catalogError = '';
            this.catalogLoading = true;
            try {
                const catalogUrl = initialData?.catalogUrl || '/pesanan/katalog';
                const res = await fetch(catalogUrl, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat katalog');
                const data = await res.json();
                if (Array.isArray(data.categories)) {
                    this.categories = data.categories;
                }
                if (data.storeSettings) {
                    this.storeSettings = {
                        jam_buka: data.storeSettings.jam_buka || this.storeSettings.jam_buka,
                        jam_tutup: data.storeSettings.jam_tutup || this.storeSettings.jam_tutup,
                        estimasi_default_jam: Number(data.storeSettings.estimasi_default_jam) || this.storeSettings.estimasi_default_jam,
                    };
                }
                if (Array.isArray(data.products)) {
                    this.products = data.products.map((p) =>
                        normalizeCatalogProduct(p, this.storeSettings.estimasi_default_jam)
                    );
                }
            } catch {
                this.catalogError = 'Gagal memuat katalog dari server. Silakan coba lagi.';
            } finally {
                this.catalogLoading = false;
                this.$nextTick(() => refreshScrollEffects());
            }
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
                this.checkoutForm.metode_pengiriman = 'ambil_toko';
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
            const currentCartQty = this.getCartQty(this.selectedProduct.id);
            const maxLimit = this.selectedProduct.bisa_dibuat_po ? 100 : this.selectedProduct.stok_harian;
            const remaining = Math.max(0, maxLimit - currentCartQty);
            if (this.detailQty < remaining) {
                this.detailQty++;
            } else if (this.selectedProduct.bisa_dibuat_po) {
                this.showToast('Maksimal pemesanan 100 pcs per produk.', 'error');
            } else {
                this.showToast(`Maksimal sisa stok yang tersedia: ${this.selectedProduct.stok_harian} pcs`, 'error');
            }
        },

        decrementDetailQty() {
            if (this.detailQty > 1) this.detailQty--;
        },

        // Cart Actions (F.19 + REQ-3.1 + Lead-Time PO)
        addToCart(product, quantity = 1) {
            if (!this.isProductAvailable(product)) {
                this.showToast(`${product.nama_produk} sedang habis dan tidak dapat ditambahkan.`, 'error');
                return false;
            }
            const existing = this.cart.find((item) => item.id === product.id);
            const currentQty = existing ? existing.qty : 0;
            const nextQty = currentQty + quantity;
            if (!product.bisa_dibuat_po && nextQty > product.stok_harian) {
                this.showToast(
                    `Jumlah melebihi sisa stok harian ${product.nama_produk} (${product.stok_harian} tersedia).`,
                    'error'
                );
                return false;
            }
            if (nextQty > 100) {
                this.showToast(`Maksimal pemesanan 100 pcs untuk ${product.nama_produk}.`, 'error');
                return false;
            }
            const resolvedGambarUrl = product.gambar_url || product.gambar || product.image || '';
            if (existing) {
                existing.qty = nextQty;
                existing.gambar_url = resolvedGambarUrl;
            } else {
                this.cart.push({ id: product.id, qty: quantity, gambar_url: resolvedGambarUrl });
            }
            saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }
            if (product.bisa_dibuat_po && nextQty > product.stok_harian) {
                this.showToast(
                    `${product.nama_produk} (+${quantity}) ditambahkan (termasuk item perlu dibuat • est. ${product.estimasi_jam} jam).`,
                    'success'
                );
            } else {
                this.showToast(`${product.nama_produk} (+${quantity}) ditambahkan ke keranjang.`, 'success');
            }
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
            if (!product.bisa_dibuat_po && next > product.stok_harian) {
                this.showToast(`Stok harian ${product.nama_produk} tersisa ${product.stok_harian} unit.`, 'error');
                return;
            }
            if (next > 100) {
                this.showToast(`Maksimal pemesanan 100 pcs untuk ${product.nama_produk}.`, 'error');
                return;
            }
            entry.qty = next;
            saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }
        },

        removeFromCart(productId) {
            this.cart = this.cart.filter((item) => item.id !== productId);
            saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }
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

        // F.20 Checkout Modal & Production Lead-Time Calculation
        maxEstimasiJam() {
            let maxJam = 0;
            for (const item of this.cartDetailedItems) {
                const stok = Number(item.stok_harian ?? 0);
                const qty = Number(item.qty ?? 1);
                if (qty > stok) {
                    maxJam = Math.max(maxJam, Number(item.estimasi_jam ?? this.storeSettings.estimasi_default_jam));
                }
            }
            return maxJam;
        },

        toLocalDatetimeInput(d) {
            const pad = (n) => String(n).padStart(2, '0');
            return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },

        minWaktuAmbil() {
            const est = this.maxEstimasiJam();
            const target = new Date();
            if (est > 0) {
                target.setHours(target.getHours() + est);
            } else {
                target.setMinutes(target.getMinutes() + 15);
            }

            const [bJam, bMen] = String(this.storeSettings.jam_buka || '07:00').split(':').map(Number);
            const [tJam, tMen] = String(this.storeSettings.jam_tutup || '21:00').split(':').map(Number);

            const buka = new Date(target);
            buka.setHours(bJam, bMen, 0, 0);
            const tutup = new Date(target);
            tutup.setHours(tJam, tMen, 0, 0);

            if (target > tutup) {
                buka.setDate(buka.getDate() + 1);
                return this.toLocalDatetimeInput(buka);
            }
            if (target < buka) {
                buka.setHours(buka.getHours() + est);
                return this.toLocalDatetimeInput(buka);
            }
            return this.toLocalDatetimeInput(target);
        },

        resetDefaultPickupTime() {
            const minVal = this.minWaktuAmbil();
            if (!this.checkoutForm.waktu_ambil || this.checkoutForm.waktu_ambil < minVal) {
                this.checkoutForm.waktu_ambil = minVal;
            }
        },

        openCheckoutModal() {
            this.lastFocusedElement = document.activeElement;
            this.cartDrawerOpen = false;
            this.mobileMenuOpen = false;
            this.checkoutError = '';
            this.checkoutErrors = {};
            if (!['qris', 'transfer'].includes(this.checkoutForm.metode_pembayaran)) {
                this.checkoutForm.metode_pembayaran = 'qris';
            }
            if (!['ambil_toko', 'diantar'].includes(this.checkoutForm.metode_pengiriman)) {
                this.checkoutForm.metode_pengiriman = 'ambil_toko';
            }
            this.checkoutModalOpen = true;
        },

        closeCheckoutModal() {
            this.checkoutModalOpen = false;
            this.restoreFocus();
        },

        onPaymentMethodChange(method) {
            if (['qris', 'transfer'].includes(method)) {
                this.checkoutForm.metode_pembayaran = method;
            }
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

            if (!['ambil_toko', 'diantar'].includes(f.metode_pengiriman)) {
                errors.metode_pengiriman = 'Pilih metode penerimaan Ambil di Toko atau Diantar Kurir.';
            }

            if (f.metode_pengiriman === 'diantar') {
                if (!f.alamat || f.alamat.trim().length < 10) {
                    errors.alamat = 'Alamat pengiriman lengkap wajib diisi (minimal 10 karakter) untuk layanan kurir.';
                }
            }

            if (!['qris', 'transfer'].includes(f.metode_pembayaran)) {
                errors.metode_pembayaran = 'Pilih metode pembayaran QRIS atau Transfer Bank.';
            }

            this.checkoutErrors = errors;
            return Object.keys(errors).length === 0;
        },

        async submitCheckout() {
            this.checkoutError = '';
            if (!this.validateCheckout()) {
                this.checkoutError = 'Periksa kembali kolom yang bertanda merah sebelum melanjutkan.';
                return;
            }

            this.checkoutLoading = true;

            try {
                const checkoutUrl = initialData?.checkoutUrl || '/checkout/dp';
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                const payload = {
                    nama: this.checkoutForm.nama.trim(),
                    no_whatsapp: this.checkoutForm.no_whatsapp,
                    metode_pengiriman: this.checkoutForm.metode_pengiriman,
                    alamat: this.checkoutForm.metode_pengiriman === 'diantar' ? this.checkoutForm.alamat.trim() : null,
                    metode_pembayaran: this.checkoutForm.metode_pembayaran,
                    catatan: this.checkoutForm.catatan.trim(),
                    items: this.cart.map((item) => ({
                        produk_roti_id: item.id,
                        jumlah: item.qty,
                    })),
                };

                const response = await fetch(checkoutUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    const serverErrors = {};
                    if (data.errors && typeof data.errors === 'object') {
                        for (const [key, messages] of Object.entries(data.errors)) {
                            const msg = Array.isArray(messages) ? messages[0] : String(messages);
                            if (key.startsWith('items')) {
                                serverErrors.cart = msg;
                            } else {
                                serverErrors[key] = msg;
                            }
                        }
                    }
                    this.checkoutErrors = serverErrors;
                    this.checkoutError = serverErrors.cart || data.message || 'Gagal memproses pesanan.';
                    await this.retryCatalogLoad();
                    return;
                }

                if (data.redirect_url) {
                    this.cart = [];
                    saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }
                    this.checkoutModalOpen = false;
                    window.location.href = data.redirect_url;
                    return;
                }

                if (Array.isArray(data.stocks)) {
                    for (const s of data.stocks) {
                        const prod = this.products.find((p) => p.id === s.id);
                        if (prod) {
                            prod.stok_harian = Math.max(0, Number(s.stok_harian) || 0);
                            prod.is_tersedia = Boolean(s.is_tersedia);
                            if (s.bisa_dibuat_po !== undefined) prod.bisa_dibuat_po = Boolean(s.bisa_dibuat_po);
                            if (s.estimasi_jam !== undefined) prod.estimasi_jam = Number(s.estimasi_jam) || prod.estimasi_jam;
                        }
                    }
                }

                if (data.order?.nomor_invoice) {
                    this.recentInvoiceCodes = [
                        data.order.nomor_invoice,
                        ...this.recentInvoiceCodes.filter((c) => c !== data.order.nomor_invoice),
                    ].slice(0, 3);
                }

                this.cart = [];
                saveJson(STORAGE_KEYS.CART, this.cart);

            // Hydrate customer checkout draft when redirected from payment cancellation
            const savedDraft = loadJson(STORAGE_KEYS.CHECKOUT_DRAFT, null);
            if (savedDraft && typeof savedDraft === 'object') {
                this.checkoutForm = {
                    ...this.checkoutForm,
                    nama: savedDraft.nama || this.checkoutForm.nama,
                    no_whatsapp: savedDraft.no_whatsapp || this.checkoutForm.no_whatsapp,
                    metode_pengiriman: savedDraft.metode_pengiriman || this.checkoutForm.metode_pengiriman,
                    alamat: savedDraft.alamat || this.checkoutForm.alamat,
                    catatan: savedDraft.catatan || this.checkoutForm.catatan,
                };
                try {
                    window.localStorage.removeItem(STORAGE_KEYS.CHECKOUT_DRAFT);
                } catch {
                    // Ignore storage errors
                }
            }

                this.checkoutModalOpen = false;
                this.activeInvoice = data.order;
                this.waRetryNotice = '';
                this.invoiceModalOpen = true;
                this.showToast(data.message || `Pesanan ${data.order?.nomor_invoice || ''} berhasil dicatat!`, 'success');
            } catch {
                this.checkoutError = 'Koneksi ke server terganggu. Periksa jaringan Anda dan coba lagi.';
            } finally {
                this.checkoutLoading = false;
            }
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

        async lookupOrderStatus() {
            const code = this.statusSearchCode.trim().toUpperCase();
            this.statusLookupError = '';
            this.statusActionMessage = '';

            if (!code) {
                this.statusLookupError = 'Masukkan nomor invoice terlebih dahulu (contoh: INV-20261215-0001).';
                this.trackedOrder = null;
                return;
            }

            this.statusLookupLoading = true;
            this.statusSearchedOnce = true;

            try {
                const statusUrl = initialData?.statusUrl || '/pesanan/status';
                const response = await fetch(`${statusUrl}?invoice=${encodeURIComponent(code)}`, {
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok || !data.order) {
                    this.trackedOrder = null;
                    this.statusLookupError =
                        data.message || `Pesanan dengan nomor "${code}" tidak ditemukan. Periksa kembali nomor invoice Anda.`;
                    return;
                }

                this.trackedOrder = data.order;
            } catch {
                this.trackedOrder = null;
                this.statusLookupError = 'Gagal mengambil status pesanan dari server. Silakan coba lagi.';
            } finally {
                this.statusLookupLoading = false;
            }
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
            this.statusActionMessage = 'Pesanan dibatalkan dan stok harian dikembalikan satu kali.';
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
            return /\.png(\?.*)?$/i.test(path) ? path.replace(/\.png(?=(\?|$))/i, '.webp') : path;
        },
    }));
}
