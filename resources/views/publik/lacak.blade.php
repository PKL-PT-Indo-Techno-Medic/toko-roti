<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan {{ $transaksi->nomor_invoice }} - Toko Roti MSA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', Arial, sans-serif; color: #333333; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen py-8 px-4">
<div class="max-w-2xl mx-auto space-y-5">

    <!-- Header Toko -->
    <div class="bg-[#421B11] text-white p-6 rounded-2xl shadow-sm flex flex-wrap justify-between items-center gap-3">
        <div>
            <p class="text-xs text-[#E2C8B2] uppercase tracking-wider">Toko Roti Makmur Sejahtera Abadi</p>
            <h1 class="text-xl font-bold mt-0.5">{{ $transaksi->nomor_invoice }}</h1>
            <p class="text-xs text-[#E2C8B2] mt-1">Atas nama: {{ $transaksi->pelanggan->nama ?? 'Pelanggan' }}</p>
        </div>
        <x-status-badge :status="$transaksi->status_pesanan" :metode="$transaksi->metode_pengiriman ?? 'ambil_toko'" class="bg-white/95" />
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

    <!-- Blok Pembayaran DP (Hanya tampil jika status masih menunggu_dp) -->
    @if($transaksi->status_pesanan === 'menunggu_dp')
        <div class="bg-white p-6 rounded-2xl border-2 border-[#1659A7]/30 shadow-sm space-y-5"
             x-data="{
                 deadline: new Date('{{ $transaksi->batas_bayar_dp?->toIso8601String() }}').getTime(),
                 sisaTeks: 'Menghitung...',
                 expired: false,
                 paid: false,
                 showCancelModal: false,
                 cancelling: false,
                 pollingTimer: null,
                 init() {
                     const tick = () => {
                         const diff = this.deadline - Date.now();
                         if (diff <= 0) {
                             this.sisaTeks = 'Waktu pembayaran habis';
                             this.expired = true;
                             clearInterval(this.pollingTimer);
                             return;
                         }
                         const m = Math.floor(diff / 60000);
                         const s = Math.floor((diff % 60000) / 1000);
                         this.sisaTeks = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
                     };
                     tick();
                     setInterval(tick, 1000);

                     // Polling real-time setiap 3 detik (ala Shopee / TikTok Shop)
                     const cekStatus = async () => {
                         if (this.expired || this.paid) return;
                         try {
                             const res = await fetch('{{ route('lacak.cek-status', $transaksi->kode_tracking) }}', {
                                 headers: { 'Accept': 'application/json' }
                             });
                             if (!res.ok) return;
                             const data = await res.json();
                             if (data.is_paid && data.redirect_url) {
                                 this.paid = true;
                                 clearInterval(this.pollingTimer);
                                 setTimeout(() => { window.location.href = data.redirect_url; }, 1400);
                             } else if (data.is_cancelled) {
                                 clearInterval(this.pollingTimer);
                                 window.location.reload();
                             }
                         } catch (e) {}
                     };
                     this.pollingTimer = setInterval(cekStatus, 3000);
                 }
             }">

            <!-- Overlay Sukses Otomatis Menutup Layar QRIS -->
            <template x-if="paid">
                <div class="py-10 text-center space-y-3">
                    <div class="w-16 h-16 mx-auto rounded-full bg-[#2F8F64]/15 text-[#2F8F64] flex items-center justify-center text-3xl font-bold">
                        &#10003;
                    </div>
                    <h2 class="text-xl font-bold text-[#2F8F64]">Pembayaran DP Berhasil Terverifikasi!</h2>
                    <p class="text-sm text-gray-500">Mengalihkan Anda ke halaman struk &amp; detail transaksi...</p>
                </div>
            </template>

            <!-- Layar Pembayaran Aktif (QRIS / Transfer) -->
            <template x-if="!paid">
                <div class="space-y-5">
                    <div class="flex flex-wrap justify-between items-center gap-2 border-b pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                <h2 class="font-bold text-base text-[#1659A7]">
                                    {{ $transaksi->metode_pembayaran === 'qris' ? 'Scan atau Simpan QRIS Pembayaran DP' : 'Transfer Bank Pembayaran DP' }}
                                </h2>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">Halaman akan otomatis berpindah segera setelah pembayaran diterima.</p>
                        </div>
                        <div class="text-right bg-red-50 px-3 py-1.5 rounded-lg border border-red-100">
                            <div class="text-[10px] uppercase text-red-500 font-semibold">Sisa Waktu</div>
                            <div class="text-base font-bold text-red-600 font-mono" x-text="sisaTeks"></div>
                        </div>
                    </div>

                    <!-- Nominal DP -->
                    <div class="p-4 rounded-xl bg-blue-50/70 border border-blue-100 flex justify-between items-center">
                        <div>
                            <span class="text-xs text-gray-600 block">Nominal DP yang Harus Dibayar</span>
                            <span class="text-[11px] text-[#1659A7]">Pastikan nominal sesuai persis hingga digit terakhir</span>
                        </div>
                        <span class="text-2xl font-bold text-[#1659A7]">Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
                    </div>

                    <!-- KARTU QRIS OTOMATIS (Jika metode QRIS & gambar tersedia) -->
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
                                <button type="button" onclick="window.location.reload()"
                                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-[#333333] rounded-lg text-xs font-semibold">
                                    Cek Status Sekarang
                                </button>
                            </div>
                            <ol class="text-left text-xs text-gray-600 bg-gray-50 p-3.5 rounded-xl border w-full space-y-1 list-decimal list-inside">
                                <li>Buka aplikasi <strong>DANA, GoPay, OVO, ShopeePay, atau Mobile Banking</strong>.</li>
                                <li>Pilih menu <strong>Scan QRIS</strong> lalu arahkan kamera ke layar, <em>atau</em> klik <strong>Simpan Gambar QRIS</strong> dan unggah dari galeri di aplikasi DANA.</li>
                                <li>Selesaikan pembayaran. Jangan tutup halaman ini&mdash;status akan otomatis terverifikasi dalam beberapa detik.</li>
                            </ol>
                        </div>
                    @endif

                    <!-- JALUR UPLOAD SCREENSHOT BUKTI BAYAR (Wajib untuk Transfer Bank / Opsional Klaim Manual Desktop) -->
                    <div class="pt-4 border-t space-y-3">
                        @if($transaksi->status_pembayaran === 'menunggu_verifikasi_dp')
                            <div class="p-4 rounded-xl bg-blue-50 border border-blue-200 text-sm text-[#1659A7]">
                                <strong>Screenshot bukti pembayaran sudah diterima!</strong> Kasir/Admin sedang memverifikasi. Halaman ini tetap otomatis beralih begitu disetujui.
                            </div>
                        @else
                            <div class="text-xs text-gray-600 space-y-1">
                                @if($transaksi->metode_pembayaran === 'transfer' || empty($transaksi->qris_url))
                                    <p class="font-semibold text-[#333333]">Rekening Transfer Bank Resmi:</p>
                                    <p class="p-2.5 bg-gray-50 border rounded-lg font-mono text-sm text-[#1659A7]">{{ $rekeningManual }}</p>
                                @else
                                    <p class="font-medium text-gray-500">Sudah membayar via QRIS / Transfer namun belum terverifikasi otomatis? Unggah screenshot bukti pembayaran Anda di sini:</p>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('lacak.upload-dp', $transaksi->kode_tracking) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2 items-center">
                                @csrf
                                <input type="file" name="bukti_dp" accept="image/*" required class="flex-1 text-xs border rounded-lg p-2 bg-white">
                                <button type="submit" x-bind:disabled="expired"
                                        class="px-4 py-2 bg-[#2F8F64] hover:bg-[#257451] disabled:bg-gray-300 text-white rounded-lg text-xs font-semibold">
                                    Kirim Screenshot Bukti
                                </button>
                            </form>
                        @endif
                    </div>

                    <!-- Tombol Batalkan Pembayaran & Kembali ke Landing Page dengan Keranjang Tersimpan -->
                    <div class="pt-4 border-t flex flex-col sm:flex-row items-center justify-between gap-3">
                        <p class="text-[11px] text-gray-500">
                            Ingin mengubah roti, jumlah, atau metode pembayaran? Anda dapat membatalkan pembayaran ini dan keranjang Anda tetap tersimpan.
                        </p>
                        <button type="button"
                                @click="showCancelModal = true"
                                x-bind:disabled="expired || cancelling"
                                class="shrink-0 px-4 py-2 rounded-lg border border-red-300 text-red-700 bg-red-50 hover:bg-red-100 disabled:opacity-50 text-xs font-semibold transition">
                            Batalkan Pembayaran
                        </button>
                    </div>

                    <!-- Modal Konfirmasi Pembatalan -->
                    <div x-show="showCancelModal"
                         x-cloak
                         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
                            <h3 class="text-base font-bold text-[#333333]">Batalkan Pembayaran Ini?</h3>
                            <p class="text-xs text-gray-600 leading-relaxed">
                                QRIS untuk pesanan <strong>{{ $transaksi->nomor_invoice }}</strong> akan dibatalkan dan tidak jadi dibayar.
                                Data pesanan tetap tersimpan di riwayat, dan <strong>seluruh isi keranjang Anda akan dikembalikan</strong> ke halaman utama.
                            </p>

                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button"
                                        @click="showCancelModal = false"
                                        class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-[#333333]">
                                    Lanjut Bayar
                                </button>

                                <form method="POST"
                                      action="{{ route('lacak.batalkan', $transaksi->kode_tracking) }}"
                                      @submit="cancelling = true; clearInterval(pollingTimer);">
                                    @csrf
                                    <button type="submit"
                                            x-bind:disabled="cancelling"
                                            class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 disabled:bg-red-300 text-white text-xs font-semibold">
                                        <span x-show="!cancelling">Ya, Batalkan &amp; Kembali</span>
                                        <span x-show="cancelling">Membatalkan...</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif

    @if(in_array($transaksi->status_pembayaran, ['dp_lunas', 'lunas'], true))
        <div class="flex justify-end">
            <a href="{{ route('lacak.berhasil', $transaksi->kode_tracking) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl text-xs font-semibold shadow-sm">
                Lihat &amp; Cetak Struk Pembayaran
            </a>
        </div>
    @endif

    <!-- Rincian Keuangan & Jadwal Ambil -->
    <div class="bg-white p-6 rounded-2xl shadow-sm space-y-4 text-sm">
        <h2 class="font-semibold text-base border-b border-[#F2E9E0] pb-2">Ringkasan Pesanan & Pembayaran</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div>
                <span class="text-gray-500 block">Metode Penerimaan</span>
                <strong class="text-sm text-[#290F0A]">
                    {{ ($transaksi->metode_pengiriman ?? 'ambil_toko') === 'diantar' ? 'Diantar Kurir' : 'Ambil Sendiri di Toko' }}
                </strong>
                @if(($transaksi->metode_pengiriman ?? 'ambil_toko') === 'diantar' && ($transaksi->alamat_pengiriman || $transaksi->pelanggan?->alamat))
                    <span class="block text-gray-600 mt-0.5">{{ $transaksi->alamat_pengiriman ?? $transaksi->pelanggan->alamat }}</span>
                @endif
            </div>
            <div>
                <span class="text-gray-500 block">{{ ($transaksi->metode_pengiriman ?? 'ambil_toko') === 'diantar' ? 'Estimasi Siap / Antar' : 'Estimasi Siap / Jadwal Ambil' }}</span>
                <strong class="text-sm text-[#6B3318]">
                    {{ $transaksi->waktu_ambil ? $transaksi->waktu_ambil->format('d M Y, H:i').' WIB' : 'Menunggu konfirmasi kasir' }}
                </strong>
            </div>
            <div>
                <span class="text-gray-500 block">Status Pembayaran</span>
                <strong class="text-sm uppercase {{ $transaksi->status_pembayaran === 'lunas' ? 'text-[#2F8F64]' : 'text-[#6B4EB5]' }}">
                    {{ str_replace('_', ' ', $transaksi->status_pembayaran) }}
                </strong>
            </div>
            @if($transaksi->info_operasional)
                <div>
                    <span class="text-gray-500 block">Info Toko / Kurir</span>
                    <strong class="text-sm text-[#290F0A]">{{ $transaksi->info_operasional }}</strong>
                </div>
            @endif
            @if($transaksi->catatan)
                <div class="sm:col-span-2">
                    <span class="text-gray-500 block">Catatan Pelanggan</span>
                    <span>{{ $transaksi->catatan }}</span>
                </div>
            @endif
        </div>

        <table class="w-full text-xs text-left border-t border-[#F2E9E0] pt-2">
            <thead class="text-gray-500 uppercase bg-gray-50">
                <tr>
                    <th class="py-2 px-3">Produk Roti</th>
                    <th class="py-2 px-3">Qty</th>
                    <th class="py-2 px-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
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

        <div class="border-t border-[#F2E9E0] pt-3 space-y-1.5 text-sm">
            <div class="flex justify-between">
                <span class="text-gray-500">Total Harga</span>
                <span class="font-semibold">Rp {{ number_format((float) $transaksi->total_harga, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-500">Nominal DP</span>
                <span class="font-semibold text-[#2F8F64]">Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-base font-bold border-t border-[#F2E9E0] pt-2">
                <span>Sisa Tagihan Saat Pengambilan</span>
                <span class="text-[#6B3318]">Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <div class="text-center">
        <a href="{{ url('/') }}" class="text-xs text-[#6B3318] hover:underline">&larr; Kembali ke Katalog Toko Roti</a>
    </div>
</div>
</body>
</html>
