@php
    $posProducts = $produks->map(fn ($p) => [
        'id' => $p->id,
        'nama_produk' => $p->nama_produk,
        'kategori' => $p->kategori?->nama_kategori ?? '-',
        'harga_jual' => (float) $p->harga_jual,
        'stok_harian' => (int) $p->stok_harian,
        'gambar' => $p->gambar_url,
    ])->values();
@endphp
@extends('layouts.kasir')
@section('title', 'Kasir POS')

@section('content')
<div class="space-y-5"
     x-data="{
                products: @js($posProducts),
                cart: [],
                tipe: @js(old('tipe_pesanan', 'langsung')),
                metode: @js(old('metode_pembayaran', 'tunai')),
                nominalBayar: @js(old('nominal_bayar', '')),
                addItem(prod) {
                    const existing = this.cart.find(i => i.id === prod.id);
                    if (existing) {
                        if (existing.qty < prod.stok_harian) existing.qty++;
                    } else if (prod.stok_harian > 0) {
                        this.cart.push({ id: prod.id, nama: prod.nama_produk, harga: prod.harga_jual, stok: prod.stok_harian, qty: 1 });
                    }
                    if (this.metode !== 'tunai' || !this.nominalBayar) {
                        this.nominalBayar = this.totalHarga;
                    }
                },
                updateQty(id, delta) {
                    const item = this.cart.find(i => i.id === id);
                    if (!item) return;
                    const next = item.qty + delta;
                    if (next <= 0) {
                        this.cart = this.cart.filter(i => i.id !== id);
                    } else if (next <= item.stok) {
                        item.qty = next;
                    }
                },
                get totalHarga() {
                    return this.cart.reduce((sum, i) => sum + (i.harga * i.qty), 0);
                },
                get kembalian() {
                    if (this.metode !== 'tunai') return 0;
                    return Math.max(0, (Number(this.nominalBayar) || 0) - this.totalHarga);
                },
                formatRp(n) {
                    return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
                }
            }"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-xl text-gray-900 leading-tight">Kasir POS (Transaksi Langsung)</h2>
                    <p class="text-sm text-gray-500 mt-0.5">Catat pembelian di toko, pre-order, atau pengiriman kurir dengan pengurangan stok otomatis.</p>
                </div>
                <a href="{{ route('operasional.transaksi.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Daftar Transaksi
                </a>
            </div>

            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Katalog Produk POS -->
                <div class="lg:col-span-7 space-y-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h3 class="font-semibold text-gray-900 mb-4">Pilih Produk Roti (Stok Tersedia)</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @forelse ($produks as $produk)
                                <button
                                    type="button"
                                    @click="addItem({ id: {{ $produk->id }}, nama_produk: @js($produk->nama_produk), harga_jual: {{ (float) $produk->harga_jual }}, stok_harian: {{ (int) $produk->stok_harian }} })"
                                    class="p-3.5 rounded-xl border border-gray-200 hover:border-[#f85322] hover:bg-orange-50/40 text-left flex items-center gap-3 transition-colors"
                                >
                                    <img src="{{ $produk->gambar_url }}"
                                         alt="{{ $produk->nama_produk }}"
                                         width="48"
                                         height="48"
                                         loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}"
                                         decoding="async"
                                         @if($loop->index < 3) fetchpriority="high" @endif
                                         class="w-12 h-12 rounded-lg object-cover bg-gray-50 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-sm text-gray-900 truncate">{{ $produk->nama_produk }}</p>
                                        <p class="text-xs text-gray-500">{{ $produk->kategori?->nama_kategori ?? '-' }} &bull; Stok: {{ $produk->stok_harian }}</p>
                                        <p class="text-sm font-bold text-[#f85322] mt-0.5">Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</p>
                                    </div>
                                </button>
                            @empty
                                <p class="text-sm text-gray-500 col-span-2">Tidak ada produk tersedia dengan stok &gt; 0.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Keranjang & Form Pembayaran -->
                <div class="lg:col-span-5">
                    <form method="POST" action="{{ route('operasional.pos.store') }}" class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-4">
                        @csrf
                        <h3 class="font-semibold text-gray-900 border-b border-gray-100 pb-3">Ringkasan Transaksi</h3>

                        <!-- Daftar Item -->
                        <div class="space-y-2 max-h-60 overflow-y-auto">
                            <template x-if="cart.length === 0">
                                <p class="text-sm text-gray-400 py-4 text-center">Klik produk di sebelah kiri untuk menambahkan item.</p>
                            </template>

                            <template x-for="(item, idx) in cart" :key="item.id">
                                <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg bg-gray-50 border border-gray-100">
                                    <input type="hidden" :name="`items[${idx}][produk_roti_id]`" :value="item.id">
                                    <input type="hidden" :name="`items[${idx}][jumlah]`" :value="item.qty">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate" x-text="item.nama"></p>
                                        <p class="text-xs text-gray-500" x-text="formatRp(item.harga) + ' x ' + item.qty"></p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" @click="updateQty(item.id, -1)" class="size-7 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm font-semibold text-sm">&minus;</button>
                                        <span class="w-6 text-center text-sm font-semibold" x-text="item.qty"></span>
                                        <button type="button" @click="updateQty(item.id, 1)" class="size-7 rounded-full bg-white hover:bg-[#FFEDE6] text-[#3B1E0E] shadow-sm font-semibold text-sm">+</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="pt-3 border-t border-gray-100 flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600">Total Tagihan</span>
                            <span class="text-xl font-bold text-[#f85322]" x-text="formatRp(totalHarga)"></span>
                        </div>

                        <!-- Data Pelanggan Opsional -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                            <div>
                                <x-input-label for="nama" value="Nama Pelanggan (opsional)" />
                                <x-text-input id="nama" name="nama" type="text" class="mt-1 block w-full text-sm" :value="old('nama')" placeholder="Umum / Nama" />
                            </div>
                            <div>
                                <x-input-label for="no_whatsapp" value="No. WhatsApp (opsional)" />
                                <x-text-input id="no_whatsapp" name="no_whatsapp" type="text" class="mt-1 block w-full text-sm" :value="old('no_whatsapp')" placeholder="0812..." />
                            </div>
                        </div>

                        <!-- Tipe & Metode -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="tipe_pesanan" value="Tipe Pesanan" />
                                <select id="tipe_pesanan" name="tipe_pesanan" x-model="tipe" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    <option value="langsung">Langsung (Walk-in)</option>
                                    <option value="preorder">Pre-order</option>
                                    <option value="kurir">Kurir</option>
                                </select>
                            </div>
                            <div>
                                <x-input-label for="metode_pembayaran" value="Metode Bayar" />
                                <select id="metode_pembayaran" name="metode_pembayaran" x-model="metode" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    <option value="tunai">Tunai</option>
                                    <option value="qris">QRIS</option>
                                    <option value="transfer">Transfer</option>
                                </select>
                            </div>
                        </div>

                        <div x-show="tipe === 'preorder'" x-cloak>
                            <x-input-label for="waktu_ambil" value="Waktu Ambil" />
                            <x-text-input id="waktu_ambil" name="waktu_ambil" type="datetime-local" class="mt-1 block w-full text-sm" :value="old('waktu_ambil')" />
                        </div>

                        <div x-show="tipe === 'kurir'" x-cloak>
                            <x-input-label for="alamat" value="Alamat Pengiriman" />
                            <textarea id="alamat" name="alamat" rows="2" class="mt-1 block w-full rounded-md border-gray-300 text-sm">{{ old('alamat') }}</textarea>
                        </div>

                        <div x-show="metode === 'tunai'" class="space-y-2 rounded-lg bg-gray-50 p-3 border border-gray-100">
                            <div class="flex items-center justify-between">
                                <x-input-label for="nominal_bayar" value="Nominal Bayar Tunai" />
                                <button type="button" @click="nominalBayar = totalHarga" class="text-xs font-semibold text-[#421b11] hover:underline">Uang Pas</button>
                            </div>
                            <x-text-input id="nominal_bayar" name="nominal_bayar" type="number" min="0" step="500" x-model="nominalBayar" class="block w-full text-sm" />
                            <p class="text-xs text-gray-600 flex justify-between">
                                <span>Kembalian:</span>
                                <strong class="text-gray-900" x-text="formatRp(kembalian)"></strong>
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="cart.length === 0"
                            class="w-full py-3 rounded-lg bg-[#f85322] hover:bg-[#e14416] disabled:opacity-50 text-white text-sm font-semibold transition-colors cursor-pointer disabled:cursor-not-allowed"
                        >
                            Simpan Transaksi POS
                        </button>
                    </form>
                </div>
            </div>
        </div>
@endsection
