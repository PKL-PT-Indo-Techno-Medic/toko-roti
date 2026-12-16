<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan {{ $transaksi->nomor_invoice }} - Toko Roti MSA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if($transaksi->snap_token && $midtransClientKey)
        <script src="{{ $midtransSnapUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
    @endif
    <style>body { font-family: 'Inter', Arial, sans-serif; color: #333333; }</style>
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
        <x-status-badge :status="$transaksi->status_pesanan" class="bg-white/95" />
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
        <div class="bg-white p-6 rounded-2xl border-2 border-amber-300 shadow-sm space-y-4"
             x-data="{
                 deadline: new Date('{{ $transaksi->batas_bayar_dp?->toIso8601String() }}').getTime(),
                 sisaTeks: 'Menghitung...',
                 expired: false,
                 init() {
                     const tick = () => {
                         const diff = this.deadline - Date.now();
                         if (diff <= 0) {
                             this.sisaTeks = 'Waktu habis (pesanan akan dibatalkan otomatis)';
                             this.expired = true;
                             return;
                         }
                         const m = Math.floor(diff / 60000);
                         const s = Math.floor((diff % 60000) / 1000);
                         this.sisaTeks = `${String(m).padStart(2,'0')} menit ${String(s).padStart(2,'0')} detik`;
                     };
                     tick();
                     setInterval(tick, 1000);
                 }
             }">
            <div class="flex flex-wrap justify-between items-center gap-2">
                <div>
                    <h2 class="font-bold text-base text-amber-900">Selesaikan Pembayaran DP</h2>
                    <p class="text-xs text-gray-500">Pesanan baru akan diproses dapur setelah DP terkonfirmasi.</p>
                </div>
                <div class="text-right">
                    <div class="text-[11px] text-gray-500">Batas Waktu Bayar</div>
                    <div class="text-sm font-bold text-red-600" x-text="sisaTeks"></div>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-amber-50 flex justify-between items-center">
                <span class="text-sm font-medium text-amber-900">Nominal DP Wajib Dibayar</span>
                <span class="text-xl font-bold text-[#6B3318]">Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }}</span>
            </div>

            <!-- Opsi A: Pembayaran Otomatis Midtrans Snap (jika tersedia) -->
            @if($transaksi->snap_token && $midtransClientKey)
                <button type="button"
                        x-bind:disabled="expired"
                        onclick="window.snap.pay('{{ $transaksi->snap_token }}', { onSuccess: () => location.reload(), onPending: () => location.reload() })"
                        class="w-full py-3 bg-[#6B3318] hover:bg-[#421B11] disabled:bg-gray-300 text-white rounded-xl font-semibold text-sm">
                    Bayar DP Otomatis (QRIS / Virtual Account)
                </button>
            @endif

            <!-- Opsi B: Fallback Transfer Bank Manual + Upload Bukti -->
            @if($transaksi->status_pembayaran === 'menunggu_verifikasi_dp')
                <div class="p-4 rounded-xl bg-[#F7ECE1] border border-[#DFC6AD] text-sm text-[#6B3318]">
                    <strong>Bukti transfer sudah diterima!</strong> Mohon tunggu Admin memverifikasi pembayaran DP Anda.
                </div>
            @else
                <div class="pt-3 border-t border-[#F2E9E0] space-y-3">
                    <div class="text-xs text-gray-600">
                        <span class="font-semibold text-[#333333]">Transfer Manual:</span> {{ $rekeningManual }}
                    </div>
                    <form method="POST" action="{{ route('lacak.upload-dp', $transaksi->kode_tracking) }}" enctype="multipart/form-data" class="flex flex-wrap gap-2 items-center">
                        @csrf
                        <input type="file" name="bukti_dp" accept="image/*" required class="flex-1 text-xs border border-[#DFD2C5] rounded-lg p-2">
                        <button type="submit"
                                x-bind:disabled="expired"
                                class="px-4 py-2 bg-[#2F8F64] hover:bg-[#257451] disabled:bg-gray-300 text-white rounded-lg text-xs font-semibold">
                            Unggah Bukti Transfer DP
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <!-- Rincian Keuangan & Jadwal Ambil -->
    <div class="bg-white p-6 rounded-2xl shadow-sm space-y-4 text-sm">
        <h2 class="font-semibold text-base border-b border-[#F2E9E0] pb-2">Ringkasan Pesanan & Pembayaran</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div>
                <span class="text-gray-500 block">Jadwal Pengambilan</span>
                <strong class="text-sm text-[#6B3318]">{{ $transaksi->waktu_ambil?->format('d M Y, H:i') }} WIB</strong>
            </div>
            <div>
                <span class="text-gray-500 block">Status Pembayaran</span>
                <strong class="text-sm uppercase {{ $transaksi->status_pembayaran === 'lunas' ? 'text-[#2F8F64]' : 'text-[#6B4EB5]' }}">
                    {{ str_replace('_', ' ', $transaksi->status_pembayaran) }}
                </strong>
            </div>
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
