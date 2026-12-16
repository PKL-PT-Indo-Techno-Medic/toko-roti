<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-semibold text-xl text-gray-900 leading-tight">{{ $transaksi->nomor_invoice }}</h2>
                    <x-order-status-badge :status="$transaksi->status_pesanan" />
                </div>
                <p class="text-sm text-gray-500 mt-0.5">
                    Dibuat {{ $transaksi->created_at?->format('d/m/Y H:i') }} &bull; Oleh: {{ $transaksi->user?->name ?? 'Pemesanan Mandiri Web' }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('operasional.transaksi.pdf', ['transaksi' => $transaksi, 'download' => 1]) }}" class="px-4 py-2 rounded-lg bg-[#421b11] hover:bg-[#482113] text-white text-sm font-semibold">
                    Download Struk PDF
                </a>
                <a href="{{ route('operasional.transaksi.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Kembali ke Daftar
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash-alerts />

            <!-- Aksi Status Pesanan & Pelunasan -->
            @if (in_array($transaksi->status_pesanan, ['diproses', 'siap_diambil'], true))
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h3 class="font-semibold text-gray-900">Perbarui Status Pesanan</h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                "Siap Diambil" mengirim notifikasi WhatsApp. "Batalkan" mengembalikan stok produk satu kali.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($transaksi->status_pesanan === 'diproses')
                                <form method="POST" action="{{ route('operasional.transaksi.update-status', $transaksi) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="siap_diambil">
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                                        Tandai Siap Diambil
                                    </button>
                                </form>
                            @endif

                            @if ((float) $transaksi->sisa_tagihan <= 0)
                                <form method="POST" action="{{ route('operasional.transaksi.update-status', $transaksi) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status_pesanan" value="selesai">
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#421b11] hover:bg-[#482113] text-white text-sm font-semibold">
                                        Tandai Selesai
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('operasional.transaksi.update-status', $transaksi) }}" onsubmit="return confirm('Batalkan pesanan ini dan kembalikan stok produk?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status_pesanan" value="batal">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold">
                                    Batalkan &amp; Pulihkan Stok
                                </button>
                            </form>
                        </div>
                    </div>

                    @if ((float) $transaksi->sisa_tagihan > 0)
                        <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <h4 class="font-semibold text-sm text-[#6B3318]">Pelunasan Sisa Tagihan Saat Pengambilan</h4>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    DP sudah dibayar: Rp {{ number_format((float) $transaksi->nominal_dp, 0, ',', '.') }} &bull;
                                    Sisa tagihan: <strong class="text-red-600">Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }}</strong>
                                </p>
                            </div>
                            <form method="POST" action="{{ route('kasir.pesanan.pelunasan', $transaksi) }}" class="flex flex-wrap items-center gap-2"
                                  data-confirm="Terima pelunasan sisa tagihan Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }} dan selesaikan pesanan?"
                                  onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('PATCH')
                                <select name="metode_pelunasan" class="rounded-lg border-gray-300 text-sm">
                                    <option value="tunai">Tunai</option>
                                    <option value="qris">QRIS</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                                <input type="number" name="nominal_pelunasan" value="{{ (float) $transaksi->sisa_tagihan }}" min="{{ (float) $transaksi->sisa_tagihan }}" step="500"
                                       class="w-36 rounded-lg border-gray-300 text-sm">
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#6B3318] hover:bg-[#421B11] text-white text-sm font-semibold">
                                    Lunasi Sisa (Rp {{ number_format((float) $transaksi->sisa_tagihan, 0, ',', '.') }})
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Info Pelanggan & Pengiriman -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-gray-500">Pelanggan</p>
                    <p class="font-semibold text-gray-900 mt-1">{{ $transaksi->pelanggan?->nama ?? 'Pelanggan Umum' }}</p>
                    @if ($transaksi->pelanggan?->no_whatsapp)
                        <p class="text-xs text-gray-500 mt-0.5">+{{ $transaksi->pelanggan->no_whatsapp }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-gray-500">Tipe &amp; Jadwal / Alamat</p>
                    <p class="font-semibold text-gray-900 mt-1 capitalize">{{ $transaksi->tipe_pesanan }}</p>
                    @if ($transaksi->waktu_ambil)
                        <p class="text-xs text-gray-500 mt-0.5">Ambil: {{ $transaksi->waktu_ambil->format('d/m/Y H:i') }}</p>
                    @elseif ($transaksi->alamat_pengiriman)
                        <p class="text-xs text-gray-500 mt-0.5">{{ $transaksi->alamat_pengiriman }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-gray-500">Pembayaran</p>
                    <p class="font-semibold text-gray-900 mt-1 uppercase">
                        {{ $transaksi->metode_pembayaran }}
                        <span class="ml-1 text-xs font-medium text-[#6B3318]">({{ str_replace('_', ' ', $transaksi->status_pembayaran ?? 'lunas') }})</span>
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Bayar Rp {{ number_format($transaksi->nominal_bayar, 0, ',', '.') }} &bull;
                        Kembali Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}
                    </p>
                    @if ((float) $transaksi->nominal_dp > 0)
                        <p class="text-xs text-gray-600 mt-0.5">
                            DP: Rp {{ number_format($transaksi->nominal_dp, 0, ',', '.') }}
                            @if ((float) $transaksi->sisa_tagihan > 0)
                                &bull; <span class="font-semibold text-red-600">Sisa: Rp {{ number_format($transaksi->sisa_tagihan, 0, ',', '.') }}</span>
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <!-- Rincian Item -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Rincian Item ({{ $transaksi->total_item }} item)</h3>
                </div>
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium">Produk</th>
                            <th class="px-5 py-3 text-center font-medium">Jumlah</th>
                            <th class="px-5 py-3 text-right font-medium">Harga Satuan</th>
                            <th class="px-5 py-3 text-right font-medium">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($transaksi->detailTransaksis as $detail)
                            <tr>
                                <td class="px-5 py-3 font-medium text-gray-900">{{ $detail->produkRoti?->nama_produk ?? 'Produk' }}</td>
                                <td class="px-5 py-3 text-center text-gray-700">{{ $detail->jumlah }}</td>
                                <td class="px-5 py-3 text-right text-gray-600">Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-900">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t border-gray-200">
                        <tr>
                            <td colspan="3" class="px-5 py-3 text-right font-semibold text-gray-700">Total Tagihan</td>
                            <td class="px-5 py-3 text-right text-base font-bold text-[#f85322]">Rp {{ number_format($transaksi->total_harga, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Log WhatsApp -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Log Notifikasi WhatsApp</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    @forelse ($transaksi->whatsappLogs as $log)
                        <div class="px-6 py-3.5 flex flex-wrap items-center justify-between gap-2 text-sm">
                            <div>
                                <code class="font-semibold text-[#421b11]">{{ $log->jenis_pesan }}</code>
                                <span class="text-gray-500">ke +{{ $log->tujuan_nomor }}</span>
                                <p class="text-xs text-gray-400 mt-0.5">Percobaan: {{ $log->jumlah_percobaan }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $log->status_kirim === 'terkirim' ? 'bg-emerald-100 text-emerald-800' : ($log->status_kirim === 'gagal' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                    {{ $log->status_kirim }}
                                </span>
                                @if ($log->status_kirim !== 'terkirim' && $log->jenis_pesan !== 'webhook_masuk')
                                    <form method="POST" action="{{ route('operasional.whatsapp-logs.retry', $log) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#421b11] hover:bg-[#482113] text-white text-xs font-semibold">
                                            Kirim Ulang
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-6 text-center text-sm text-gray-500">Belum ada log WhatsApp untuk transaksi ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
