# toko-roti
# Toko Roti Makmur Sejahtera Abadi

Landing page interaktif dan simulasi pemesanan mandiri pelanggan untuk **Toko Roti Makmur Sejahtera Abadi**, dibangun mengikuti desain Figma dan spesifikasi dokumen SKPL ([docs/SKPL - Toko Roti Makmur Sejahtera Abadi.pdf](docs/SKPL%20-%20Toko%20Roti%20Makmur%20Sejahtera%20Abadi.pdf)).

---
title: Toko Roti
emoji: 🥐
colorFrom: blue
colorTo: green
sdk: docker
app_port: 7860
pinned: false
link: https://toko-roti-liart.vercel.app/
---

## Stack Frontend
- **Laravel 13 (Blade Views)** untuk rendering tampilan statis awal
- **Tailwind CSS v4** (`@tailwindcss/vite`) dengan design token dari Figma
- **Alpine.js** untuk state interaktif katalog, keranjang, checkout, invoice, dan cek status pesanan (simulasi lokal via `localStorage`)
- **GSAP + ScrollTrigger** untuk efek scroll (Hero Parallax `0.3x` / `1.0x`, Horizontal Scroll katalog produk, dan Pinned Section 3 tahap keunggulan)
- **Inter Variable (`@fontsource-variable/inter`)** dengan optical sizing (`opsz 14..32`) dan fallback statis `@fontsource/inter`

## Struktur Utama
- `data/` — Data dummy JSON sesuai skema ERD SKPL (`categories.json`, `products.json`, `product-assets.json`, `bakery.json`, `sample-orders.json`)
- `resources/views/welcome.blade.php` — Halaman landing page utama (`F.16`–`F.22`)
- `resources/views/partials/` — Komponen section (`navbar`, `hero`, `products`, `chef-spotlight`, `promotions`, `testimonials`, `order-cta`) dan modal (`product-detail-modal`, `cart-drawer`, `checkout-modal`, `invoice-modal`, `order-status-modal`)
- `resources/js/bakery-app.js` — Logika frontend keranjang, validasi checkout, simulasi pengurangan/rollback stok, invoice, dan pelacakan status pesanan
- `resources/js/scroll-effects.js` — Konfigurasi GSAP ScrollTrigger (`gsap.matchMedia`, responsive `< 768px`, dan `prefers-reduced-motion`)
- `resources/css/app.css` — Token warna, radius, shadow, dan skala tipografi Figma
- `public/assets/` — Aset visual Figma dan foto produk

## Fitur Tahap Frontend (Simulasi Lokal)
- Katalog produk dengan filter kategori, pencarian, status ketersediaan stok harian (`Habis` saat stok 0), dan horizontal scroll
- Detail produk (`F.18`), keranjang belanja (`F.19`), dan checkout mandiri tanpa akun (`F.20`) untuk tipe **Ambil di Toko / Pre-order** maupun **Antar Kurir**
- Validasi dan normalisasi nomor WhatsApp ke format `62xxx`, pilihan metode pembayaran (`Tunai`, `QRIS`, `Transfer`), serta simulasi kembalian
- Invoice otomatis (`F.21`), pratinjau simulasi log notifikasi WhatsApp, serta pengecekan status pesanan (`F.22`) dengan demo simulasi perubahan status & pemulihan stok

## Cara Menjalankan Secara Lokal
1. Instal dependensi PHP dan JavaScript:
   ```bash
   composer install
   npm install
   ```
2. Salin konfigurasi contoh bila belum ada `.env`, lalu buat key aplikasi:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Build aset frontend:
   ```bash
   npm run build
   ```
4. Jalankan server lokal:
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
5. Buka `http://127.0.0.1:8000` di browser.
