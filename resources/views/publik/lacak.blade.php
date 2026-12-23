@php
    $isDiantar = ($transaksi->metode_pengiriman ?? 'ambil_toko') === 'diantar';
    $initialLabel = match ($transaksi->status_pesanan) {
        'menunggu_dp'   => 'Menunggu Pembayaran DP',
        'masuk_antrean' => 'Masuk Antrean Dapur',
        'diproses'      => $isDiantar ? 'Persiapan & Baking' : 'Sedang Dibuat',
        'siap_diambil'  => 'Ready / Siap Diambil',
        'dikirim'       => 'Sedang Diantar Kurir',
        'selesai'       => 'Selesai',
        'batal'         => 'Dibatalkan',
        default         => ucfirst((string) $transaksi->status_pesanan),
    };
    $initialIsPaid = in_array($transaksi->status_pembayaran, ['dp_lunas', 'lunas'], true)
        || in_array($transaksi->status_pesanan, ['masuk_antrean', 'diproses', 'siap_diambil', 'dikirim', 'selesai'], true);

    $trackerConfig = [
        'invoice'              => $transaksi->nomor_invoice,
        'initialStatus'        => $transaksi->status_pesanan,
        'initialPaymentStatus' => $transaksi->status_pembayaran,
        'initialLabel'         => $initialLabel,
        'initialIsPaid'        => $initialIsPaid,
        'nominalDp'            => 'Rp '.number_format((float) $transaksi->nominal_dp, 0, ',', '.'),
        'paidAt'               => ($transaksi->dp_paid_at ?? $transaksi->updated_at ?? now())->format('d M Y, H:i').' WIB',
        'waktuAmbil'           => $transaksi->waktu_ambil ? $transaksi->waktu_ambil->format('d M Y, H:i').' WIB' : '',
        'deadlineIso'          => $transaksi->batas_bayar_dp?->toIso8601String(),
        'cekStatusUrl'         => route('lacak.cek-status', $transaksi->kode_tracking),
        'berhasilUrl'          => route('lacak.berhasil', $transaksi->kode_tracking),
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="tracker-config" content="{{ json_encode($trackerConfig, JSON_THROW_ON_ERROR) }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Lacak &amp; Pembayaran {{ $transaksi->nomor_invoice }} - Toko Roti MSA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
    window.__TRACKER_CFG__ = JSON.parse(
        document.querySelector('meta[name="tracker-config"]')?.getAttribute('content') || '{}'
    );

    window.orderTracker = function () {
        const cfg = window.__TRACKER_CFG__;
        const seenKey = 'msa_paid_modal_seen_' + cfg.invoice;

        return {
            statusPesanan: cfg.initialStatus,
            statusPembayaran: cfg.initialPaymentStatus,
            statusLabel: cfg.initialLabel,
            isPaid: cfg.initialIsPaid,
            waktuAmbil: cfg.waktuAmbil,
            berhasilUrl: cfg.berhasilUrl,
            deadline: cfg.deadlineIso ? new Date(cfg.deadlineIso).getTime() : null,
            sisaTeks: '05:00',
            expired: false,
            checking: false,
            pendingForceRetry: false,
            showSuccessModal: false,
            showCancelModal: false,
            cancelling: false,
            copiedUrl: false,
            paidMeta: { nominalDp: cfg.nominalDp, paidAt: cfg.paidAt },
            toast: { show: false, type: 'info', message: '', timer: null },
            pollingTimer: null,
            countdownTimer: null,

            init() {
                // Jika webhook sudah melunasi sebelum halaman dibuka, tetap tampilkan Modal Sukses 1x!
                if (this.isPaid && !sessionStorage.getItem(seenKey)) {
                    this.showSuccessModal = true;
                }

                if (this.statusPesanan === 'menunggu_dp' && this.deadline) {
                    this.startCountdown();
                }

                if (!['selesai', 'batal'].includes(this.statusPesanan)) {
                    this.startPolling();
                }

                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        this.stopPolling();
                    } else if (!this.expired && !['selesai', 'batal'].includes(this.statusPesanan)) {
                        this.cekStatus(this.statusPesanan === 'menunggu_dp');
                        this.startPolling();
                    }
                });
            },

            startCountdown() {
                const tick = () => {
                    const diff = this.deadline - Date.now();
                    if (diff <= 0) {
                        this.sisaTeks = '00:00';
                        this.expired = true;
                        clearInterval(this.countdownTimer);
                        this.stopPolling();
                        this.cekStatus(true);
                        return;
                    }
                    const m = Math.floor(diff / 60000);
                    const s = Math.floor((diff % 60000) / 1000);
                    this.sisaTeks = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                };
                tick();
                this.countdownTimer = setInterval(tick, 1000);
            },

            startPolling() {
                this.stopPolling();
                if (this.expired || ['selesai', 'batal'].includes(this.statusPesanan)) return;
                const intervalMs = this.statusPesanan === 'menunggu_dp' ? 3000 : 10000;
                this.pollingTimer = setInterval(() => this.cekStatus(false), intervalMs);
            },

            async copyQrisUrl(url) {
                try {
                    await navigator.clipboard.writeText(url);
                    this.copiedUrl = true;
                    this.showToast('QR Code Image URL Midtrans berhasil disalin! Tempelkan di Simulator Midtrans.', 'success');
                    setTimeout(() => { this.copiedUrl = false; }, 3000);
                } catch (e) {
                    window.prompt('Salin URL Gambar QRIS Midtrans di bawah ini:', url);
                }
            },

            stopPolling() {
                if (this.pollingTimer) {
                    clearInterval(this.pollingTimer);
                    this.pollingTimer = null;
                }
            },

            showToast(message, type = 'info') {
                clearTimeout(this.toast.timer);
                this.toast = {
                    show: true,
                    type,
                    message,
                    timer: setTimeout(() => { this.toast.show = false; }, 5000)
                };
            },

            async cekStatus(force = false) {
                // Jika sedang auto-poll lalu user klik tombol manual, antrekan agar klik tidak hilang!
                if (this.checking) {
                    if (force) this.pendingForceRetry = true;
                    return;
                }

                this.checking = true;

                try {
                    const url = `${cfg.cekStatusUrl}?force=${force ? 1 : 0}&_t=${Date.now()}`;
                    const res = await fetch(url, {
                        method: 'GET',
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    if (!res.ok) {
                        if (force) this.showToast(`Gagal mengecek status (HTTP ${res.status}). Coba lagi.`, 'warning');
                        return;
                    }

                    const data = await res.json();
                    const statusSebelumnya = this.statusPesanan;
                    const sebelumnyaBelumBayar = !this.isPaid;

                    this.statusPesanan = data.status_pesanan;
                    this.statusPembayaran = data.status_pembayaran;
                    this.statusLabel = data.status_label;
                    if (data.waktu_ambil_formatted) this.waktuAmbil = data.waktu_ambil_formatted;

                    // 1. Pembayaran baru terverifikasi -> tutup QRIS & munculkan Floating Modal Sukses
                    if (data.is_paid && (sebelumnyaBelumBayar || !sessionStorage.getItem(seenKey))) {
                        this.isPaid = true;
                        this.paidMeta = {
                            nominalDp: data.nominal_dp_formatted || this.paidMeta.nominalDp,
                            paidAt: data.dp_paid_at_formatted || this.paidMeta.paidAt
                        };
                        this.showCancelModal = false;
                        this.showSuccessModal = true;
                        clearInterval(this.countdownTimer);
                        this.startPolling();
                        return;
                    }

                    // 2. Pesanan dibatalkan / kedaluwarsa
                    if (data.is_cancelled && statusSebelumnya !== 'batal') {
                        this.stopPolling();
                        clearInterval(this.countdownTimer);
                        this.showToast('Pesanan telah dibatalkan atau melewati batas waktu pembayaran.', 'warning');
                        setTimeout(() => window.location.reload(), 1500);
                        return;
                    }

                    // 3. Update status dapur / kurir dari kasir
                    if (statusSebelumnya !== data.status_pesanan) {
                        this.showToast(`Status pesanan diperbarui: ${data.status_label}`, 'success');
                        if (data.status_pesanan === 'selesai') this.stopPolling();
                        return;
                    }

                    // 4. Klik manual saat masih pending
                    if (force && data.feedback_message) {
                        this.showToast(data.feedback_message, 'warning');
                    }
                } catch (e) {
                    if (force) this.showToast('Koneksi bermasalah. Periksa internet Anda lalu coba lagi.', 'warning');
                } finally {
                    this.checking = false;
                    if (this.pendingForceRetry) {
                        this.pendingForceRetry = false;
                        this.cekStatus(true);
                    }
                }
            },

            tutupModalSukses() {
                // Tutup mulus di halaman yang sama TANPA reload paksa
                sessionStorage.setItem(seenKey, '1');
                this.showSuccessModal = false;
            }
        };
    };
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, sans-serif; color: #333333; }
        [x-cloak] { display: none !important; }
        @keyframes popIn {
            0% { transform: scale(0.8); opacity: 0; }
            70% { transform: scale(1.06); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-pop { animation: popIn 0.35s ease-out forwards; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8 px-4 pb-24" x-data="orderTracker()">

<!-- 1. FLOATING TOAST NOTIFIKASI LIVE (Pojok Kanan Atas) -->
<div x-show="toast.show"
     x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed top-4 right-4 z-50 max-w-sm w-[calc(100%-2rem)] rounded-xl shadow-lg border p-4 flex items-start gap-3"
     :class="toast.type === 'success' ? 'bg-[#2F8F64] text-white border-[#257451]' : (toast.type === 'warning' ? 'bg-amber-50 text-amber-900 border-amber-300' : 'bg-[#1659A7] text-white border-blue-800')">
    <div class="flex-1 text-xs font-medium leading-relaxed" x-text="toast.message"></div>
    <button type="button" @click="toast.show = false" class="text-sm font-bold opacity-80 hover:opacity-100">&times;</button>
</div>

<!-- 2. FLOATING MODAL PEMBAYARAN BERHASIL (Muncul di Halaman QRIS yang Sama + Tombol Tutup) -->
<div x-show="showSuccessModal"
     x-cloak
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-7 shadow-2xl text-center space-y-5 relative animate-pop">
        <!-- Tombol Tutup Silang Pojok Kanan Atas -->
        <button type="button"
                @click="tutupModalSukses()"
                aria-label="Tutup notifikasi"
                class="absolute top-4 right-4 w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center text-lg font-bold">
            &times;
        </button>

        <!-- Ikon Sukses Animasi -->
        <div class="w-20 h-20 mx-auto rounded-full bg-[#2F8F64]/15 flex items-center justify-center">
            <svg class="w-11 h-11 text-[#2F8F64]" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <div class="space-y-1.5">
            <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#2F8F64]/15 text-[#2F8F64]">
                Terverifikasi Otomatis
            </span>
            <h2 class="text-2xl font-bold text-[#333333]">Pembayaran DP Berhasil!</h2>
            <p class="text-xs text-gray-500 leading-relaxed">
                Terima kasih! Pembayaran DP Anda telah kami terima dan bukti konfirmasi lengkap telah dikirim ke WhatsApp Anda.
            </p>
        </div>

        <div class="bg-gray-50 rounded-2xl border p-4 text-xs space-y-2 text-left">
            <div class="flex justify-between">
                <span class="text-gray-500">Nomor Invoice</span>
                <span class="font-bold text-[#1659A7]">{{ $transaksi->nomor_invoice }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Nominal DP Dibayar</span>
                <span class="font-bold text-[#2F8F64]" x-text="paidMeta.nominalDp"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Waktu Verifikasi</span>
                <span class="font-medium" x-text="paidMeta.paidAt"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Status Pesanan</span>
                <span class="font-bold text-[#1659A7]" x-text="statusLabel"></span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
            <a :href="berhasilUrl"
               class="flex-1 py-3 px-4 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl text-xs font-semibold text-center">
                Lihat &amp; Cetak Struk
            </a>
            <button type="button"
                    @click="tutupModalSukses()"
                    class="py-3 px-5 bg-gray-100 hover:bg-gray-200 text-[#333333] rounded-xl text-xs font-semibold">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- 3. FLOATING ACTION BUTTON (FAB) "Cek Pembayaran" (Selalu mudah dijangkau saat layar QRIS aktif) -->
<div x-show="statusPesanan === 'menunggu_dp' && !expired && !showSuccessModal"
     x-cloak
     class="fixed bottom-5 right-5 z-40">
    <button type="button"
            @click="cekStatus(true)"
            x-bind:disabled="checking"
            class="flex items-center gap-2.5 px-5 py-3.5 rounded-full bg-[#2F8F64] hover:bg-[#257451] disabled:bg-gray-400 text-white shadow-xl text-xs sm:text-sm font-semibold transition transform active:scale-95">
        <svg x-show="checking" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <svg x-show="!checking" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
        </svg>
        <span x-text="checking ? 'Mengecek ke Midtrans...' : 'Cek Status Pembayaran'"></span>
    </button>
</div>

<!-- KONTEN UTAMA HALAMAN -->
<div class="max-w-2xl mx-auto space-y-5">
    <!-- Header Toko & Status Live -->
    <div class="bg-[#1659A7] text-white p-6 rounded-2xl shadow-sm flex flex-wrap justify-between items-center gap-3">
        <div>
            <p class="text-xs text-blue-100 uppercase tracking-wider">
                {{ \App\Models\PengaturanToko::getValue('nama_toko', 'Toko Roti Makmur Sejahtera Abadi') }}
            </p>
            <h1 class="text-xl font-bold mt-0.5">{{ $transaksi->nomor_invoice }}</h1>
            <p class="text-xs text-blue-100 mt-1">Atas nama: {{ $transaksi->pelanggan->nama ?? 'Pelanggan' }}</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white text-[#1659A7]" x-text="statusLabel"></span>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-[#2F8F64]/10 border border-[#2F8F64] text-[#2F8F64] text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error') || $errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-700 text-sm">
            {{ session('error') ?? $errors->first() }}
        </div>
    @endif

    <!-- Banner Status Lunas + Tombol Cetak (Muncul otomatis segera setelah bayar berhasil) -->
    <div x-show="isPaid" x-cloak class="bg-[#2F8F64]/10 border border-[#2F8F64]/40 p-5 rounded-2xl flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-[#2F8F64] text-white flex items-center justify-center font-bold text-lg">&#10003;</div>
            <div>
                <h2 class="font-bold text-sm text-[#2F8F64]">Pembayaran DP Telah Terverifikasi</h2>
                <p class="text-xs text-gray-600">Status pesanan Anda terpantau otomatis secara real-time di halaman ini.</p>
            </div>
        </div>
        <a :href="berhasilUrl" class="px-4 py-2 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl text-xs font-semibold">
            Lihat &amp; Cetak Struk
        </a>
    </div>

    <!-- BLOK QRIS / PEMBAYARAN DP (Otomatis hilang saat pembayaran berhasil) -->
    @if($transaksi->status_pesanan === 'menunggu_dp')
    <div x-show="statusPesanan === 'menunggu_dp' && !isPaid" class="bg-white p-6 rounded-2xl border-2 border-[#1659A7]/30 shadow-sm space-y-5">
        <div class="flex flex-wrap justify-between items-center gap-2 border-b pb-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    <h2 class="font-bold text-base text-[#1659A7]">
                        {{ $transaksi->metode_pembayaran === 'qris' ? 'Scan atau Simpan QRIS Pembayaran DP' : 'Transfer Bank Pembayaran DP' }}
                    </h2>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    Sistem memeriksa pembayaran otomatis. Anda juga dapat menekan tombol hijau di kanan bawah.
                </p>
            </div>
            <div class="text-right bg-red-50 px-3 py-1.5 rounded-lg border border-red-100">
                <div class="text-[10px] uppercase text-red-500 font-semibold">Sisa Waktu</div>
                <div class="text-base font-bold text-red-600 font-mono" x-text="sisaTeks"></div>
            </div>
        </div>

        <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-100 flex justify-between items-center">
            <div>
                <span class="text-xs text-gray-600 block">Nominal DP Wajib Dibayar</span>
                <span class="text-[11px] text-[#1659A7]">Selesaikan sebelum waktu habis</span>
            </div>
            <span class="text-2xl font-bold text-[#1659A7]">Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
        </div>

        @if($transaksi->metode_pembayaran === 'qris' && $transaksi->qris_url)
            <div class="flex flex-col items-center text-center space-y-3 py-2">
                <div class="p-4 bg-white rounded-2xl border-2 border-gray-200 shadow-sm inline-block">
                    <img src="{{ $transaksi->qris_url }}"
                         alt="QRIS Pembayaran {{ $transaksi->nomor_invoice }}"
                         class="w-60 h-60 object-contain mx-auto">
                </div>

                <div class="flex flex-wrap justify-center gap-2">
                    <a href="{{ route('lacak.qris-download', $transaksi->kode_tracking) }}"
                       class="px-4 py-2 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-lg text-xs font-semibold">
                        Simpan / Download Gambar QRIS
                    </a>
                    <button type="button"
                            @click="cekStatus(true)"
                            x-bind:disabled="checking"
                            class="px-4 py-2 bg-[#2F8F64] hover:bg-[#257451] disabled:bg-gray-300 text-white rounded-lg text-xs font-semibold">
                        <span x-text="checking ? 'Memeriksa...' : 'Saya Sudah Bayar (Cek Sekarang)'"></span>
                    </button>
                </div>

                <ol class="text-left text-xs text-gray-600 bg-gray-50 p-3.5 rounded-xl border w-full space-y-1 list-decimal list-inside">
                    <li>Buka aplikasi <strong>DANA, GoPay, OVO, ShopeePay, atau Mobile Banking</strong>.</li>
                    <li>Scan QRIS di atas <em>atau</em> klik <strong>Simpan Gambar QRIS</strong> lalu unggah dari galeri pada menu Scan QRIS di aplikasi Anda.</li>
                    <li>Kembali ke halaman ini &mdash; notifikasi <strong>Pembayaran Berhasil</strong> akan langsung muncul otomatis.</li>
                </ol>

                @if(! config('services.midtrans.is_production') && ! empty($transaksi->qris_url))
                    <div class="w-full text-left p-3.5 rounded-xl bg-amber-50 border border-amber-300 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-amber-900">
                                Mode Pengujian Sandbox Midtrans
                            </span>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-amber-200 text-amber-900 font-semibold">
                                Otomatis Sembunyi di Production
                            </span>
                        </div>
                        <p class="text-[11px] text-amber-800 leading-relaxed">
                            QRIS Sandbox tidak dapat dibayar via DANA/e-Wallet asli. Gunakan tombol di bawah untuk menyalin
                            <strong>QR Code Image URL</strong> resmi Midtrans (bukan hasil scan QR dan bukan link localhost), lalu tempel di Simulator Midtrans.
                        </p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button"
                                    @click="copyQrisUrl(@js($transaksi->qris_url))"
                                    class="px-3 py-1.5 bg-amber-700 hover:bg-amber-800 text-white rounded-lg text-xs font-semibold">
                                <span x-text="copiedUrl ? 'URL Tersalin!' : '1. Salin QR Code Image URL'"></span>
                            </button>
                            <a href="https://simulator.sandbox.midtrans.com/v2/qris/index"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="px-3 py-1.5 bg-amber-200/70 hover:bg-amber-200 text-amber-950 rounded-lg text-xs font-semibold">
                                2. Buka Simulator QRIS Midtrans &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Jalur Upload Screenshot Bukti Pembayaran (Transfer Bank / Klaim Manual Desktop) -->
        <div class="pt-4 border-t space-y-3">
            @if($transaksi->status_pembayaran === 'menunggu_verifikasi_dp')
                <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-sm text-[#1659A7]">
                    <strong>Screenshot bukti pembayaran sudah diterima!</strong> Kasir sedang memverifikasi &mdash; halaman ini akan langsung menampilkan notifikasi berhasil begitu disetujui.
                </div>
            @else
                <div class="text-xs text-gray-600 space-y-1">
                    @if($transaksi->metode_pembayaran === 'transfer' || empty($transaksi->qris_url))
                        <p class="font-semibold text-[#333333]">Rekening Transfer Bank Resmi:</p>
                        <p class="p-2.5 bg-gray-50 border rounded-lg font-mono text-sm text-[#1659A7]">{{ $rekeningManual }}</p>
                    @else
                        <p class="font-medium text-gray-500">Bayar dari desktop / butuh verifikasi manual kasir? Unggah screenshot bukti pembayaran di sini:</p>
                    @endif
                </div>

                <form method="POST"
                      action="{{ route('lacak.upload-dp', $transaksi->kode_tracking) }}"
                      enctype="multipart/form-data"
                      class="flex flex-wrap gap-2 items-center">
                    @csrf
                    <input type="file" name="bukti_dp" accept="image/*" required class="flex-1 text-xs border rounded-lg p-2 bg-white">
                    <button type="submit" x-bind:disabled="expired"
                            class="px-4 py-2 bg-[#2F8F64] hover:bg-[#257451] disabled:bg-gray-300 text-white rounded-lg text-xs font-semibold">
                        Kirim Screenshot Bukti
                    </button>
                </form>
            @endif
        </div>

        <!-- Tombol Batalkan Pembayaran (Keranjang Tetap Tersimpan) -->
        <div class="pt-4 border-t flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-[11px] text-gray-500">
                Salah pilih item atau metode bayar? Batalkan pembayaran ini dan keranjang Anda tetap tersimpan utuh.
            </p>
            <button type="button"
                    @click="showCancelModal = true"
                    x-bind:disabled="expired || cancelling"
                    class="shrink-0 px-4 py-2 rounded-lg bg-red-100/80 hover:bg-red-200/80 text-red-700 disabled:opacity-50 text-xs font-semibold">
                Batalkan Pembayaran
            </button>
        </div>
    </div>

    <!-- Modal Konfirmasi Batalkan Pembayaran -->
    <div x-show="showCancelModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
            <h3 class="text-base font-bold text-[#333333]">Batalkan Pembayaran Ini?</h3>
            <p class="text-xs text-gray-600 leading-relaxed">
                QRIS untuk <strong>{{ $transaksi->nomor_invoice }}</strong> akan dibatalkan. Riwayat pesanan tetap tersimpan, dan <strong>isi keranjang Anda akan dikembalikan ke halaman utama</strong>.
            </p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="showCancelModal = false" class="px-4 py-2 rounded-lg bg-gray-100 text-xs font-semibold">
                    Lanjut Bayar
                </button>
                <form method="POST" action="{{ route('lacak.batalkan', $transaksi->kode_tracking) }}" @submit="cancelling = true; stopPolling();">
                    @csrf
                    <button type="submit" x-bind:disabled="cancelling" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">
                        <span x-text="cancelling ? 'Membatalkan...' : 'Ya, Batalkan & Kembali'"></span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Ringkasan Pesanan & Informasi Toko -->
    <div class="bg-white p-6 rounded-2xl border shadow-sm space-y-4 text-sm">
        <h2 class="font-semibold text-base border-b pb-2">Ringkasan Pesanan &amp; Info Pengambilan</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div>
                <span class="text-gray-500 block">Estimasi Siap / Jadwal Ambil</span>
                <strong class="text-sm text-[#1659A7]" x-text="waktuAmbil || 'Akan dikonfirmasi oleh kasir via WA'"></strong>
            </div>
            <div>
                <span class="text-gray-500 block">Metode Penerimaan</span>
                <strong class="text-sm">{{ $transaksi->metode_pengiriman === 'diantar' ? 'Diantar Kurir' : 'Ambil Sendiri di Toko' }}</strong>
            </div>
            <div class="sm:col-span-2 bg-gray-50 p-3 rounded-xl border text-gray-600">
                <strong class="text-[#333333] block mb-0.5">Lokasi Toko:</strong>
                {{ \App\Models\PengaturanToko::getValue('alamat_toko', '-') }}
                ({{ \App\Models\PengaturanToko::getValue('kontak_toko', '-') }})
            </div>
        </div>

        <table class="w-full text-xs text-left border-t pt-2">
            <thead class="text-gray-500 uppercase bg-gray-50">
                <tr>
                    <th class="py-2 px-3">Produk Roti</th>
                    <th class="py-2 px-3">Qty</th>
                    <th class="py-2 px-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($transaksi->detailTransaksis as $item)
                    <tr>
                        <td class="py-2.5 px-3">
                            <div class="font-medium">{{ $item->produkRoti->nama_produk ?? 'Produk' }}</div>
                            @if($item->jumlah_perlu_dibuat > 0)
                                <div class="text-[11px] text-amber-700">{{ $item->jumlah_perlu_dibuat }} pcs dibuat fresh oleh dapur</div>
                            @endif
                        </td>
                        <td class="py-2.5 px-3">{{ $item->jumlah }}x</td>
                        <td class="py-2.5 px-3 text-right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="border-t pt-3 space-y-1.5 text-sm">
            <div class="flex justify-between">
                <span class="text-gray-500">Total Pesanan</span>
                <span class="font-semibold">Rp {{ number_format((float) $transaksi->total_harga, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Nominal DP</span>
                <span class="font-semibold text-[#2F8F64]">Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-base font-bold border-t pt-2">
                <span>Sisa Tagihan Saat Serah Terima</span>
                <span class="text-[#1659A7]">Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <div class="text-center">
        <a href="{{ url('/') }}" class="text-xs text-[#1659A7] hover:underline">&larr; Kembali ke Katalog Toko Roti</a>
    </div>
</div>
</body>
</html>
