@extends('layouts.admin')
@section('title', 'Produk Roti')
@section('heading', 'Data Produk Roti')

@section('content')
<div x-data="produkImageManager()">
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl shadow-sm h-fit">
        <h3 class="font-semibold mb-4">{{ $editItem ? 'Edit Produk Roti' : 'Tambah Produk Roti' }}</h3>
        <form method="POST" action="{{ $editItem ? route('admin.produk.update', $editItem) : route('admin.produk.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            @if($editItem) @method('PUT') @endif

            <div>
                <label for="kategori_id" class="block text-sm font-medium mb-1">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" @selected(old('kategori_id', $editItem->kategori_id ?? '') == $kat->id)>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="nama_produk" class="block text-sm font-medium mb-1">Nama Produk</label>
                <input id="nama_produk" type="text" name="nama_produk" value="{{ old('nama_produk', $editItem->nama_produk ?? '') }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label for="deskripsi_singkat" class="block text-sm font-medium text-gray-700 mb-1">
                    Deskripsi Singkat <span class="text-xs font-normal text-gray-400">(Tampil di kartu katalog)</span>
                </label>
                <input id="deskripsi_singkat"
                    type="text"
                    name="deskripsi_singkat"
                    maxlength="255"
                    value="{{ old('deskripsi_singkat', $editItem->deskripsi_singkat ?? '') }}"
                    placeholder="Contoh: Roti manis lembut dengan isian cokelat lumer."
                    class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">
                @error('deskripsi_singkat')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="deskripsi_lengkap" class="block text-sm font-medium text-gray-700 mb-1">
                    Deskripsi Lengkap <span class="text-xs font-normal text-gray-400">(Tampil di detail produk)</span>
                </label>
                <textarea id="deskripsi_lengkap"
                        name="deskripsi_lengkap"
                        rows="3"
                        maxlength="2000"
                        placeholder="Contoh: Dipanggang segar setiap pagi dengan adonan susu lembut dan isian cokelat pekat..."
                        class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-[#1659A7]/30 focus:border-[#1659A7]">{{ old('deskripsi_lengkap', $editItem->deskripsi_lengkap ?? '') }}</textarea>
                @error('deskripsi_lengkap')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="harga_jual" class="block text-sm font-medium mb-1">Harga Jual (Rp)</label>
                <input id="harga_jual" type="number" min="0" name="harga_jual" value="{{ old('harga_jual', $editItem->harga_jual ?? 0) }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div>
                <label for="stok_harian" class="block text-sm font-medium mb-1">Stok Harian</label>
                <input id="stok_harian" type="number" min="0" name="stok_harian" value="{{ old('stok_harian', $editItem->stok_harian ?? 0) }}" class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm" required>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="is_tersedia" value="0">
                <input type="checkbox" id="is_tersedia" name="is_tersedia" value="1"
                       @checked(old('is_tersedia', $editItem->is_tersedia ?? true))>
                <label for="is_tersedia" class="text-sm">Tersedia di Katalog & POS</label>
            </div>
            <div>
                <label for="estimasi_jam_buat" class="block text-sm font-medium mb-1">Estimasi Jam Buat (Opsional)</label>
                <input id="estimasi_jam_buat" type="number" min="1" max="168" name="estimasi_jam_buat"
                       value="{{ old('estimasi_jam_buat', $editItem->estimasi_jam_buat ?? '') }}"
                       placeholder="Kosong = ikut default toko"
                       class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input type="hidden" name="bisa_dibuat_po" value="0">
                <input type="checkbox" id="bisa_dibuat_po" name="bisa_dibuat_po" value="1"
                       @checked(old('bisa_dibuat_po', $editItem->bisa_dibuat_po ?? true))>
                <label for="bisa_dibuat_po" class="text-sm">Boleh Dibuat (PO) jika stok 0</label>
            </div>
            <div>
                <label for="gambar" class="block text-sm font-medium mb-1">Foto Produk (Opsional)</label>
                <input id="gambar" type="file" name="gambar" accept="image/*"
                       class="w-full border border-[#DFD2C5] rounded-lg px-3 py-2 text-xs bg-white">
                <p class="text-xs text-gray-500 mt-1">JPG/PNG/WebP maks 5 MB. Otomatis dioptimalkan ke WebP (fallback: aset <code>images/produk/{id}</code>).</p>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="px-4 py-2 bg-[#6B3318] hover:bg-[#421B11] text-white rounded-lg text-sm font-medium">Simpan</button>
                @if($editItem)
                    <a href="{{ route('admin.produk.index') }}" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Batal</a>
                @endif
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">ID & Foto</th>
                    <th class="px-4 py-3">Produk</th>
                    <th class="px-4 py-3">Harga</th>
                    <th class="px-4 py-3">Stok</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#F2E9E0]">
                @foreach($produks as $p)
                    <tr>
                        <td class="px-4 py-3 flex items-center gap-2">
                            <img src="{{ $p->gambar_url }}"
                                 alt="{{ $p->nama_produk }}"
                                 width="40"
                                 height="40"
                                 loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}"
                                 decoding="async"
                                 @if($loop->index < 3) fetchpriority="high" @endif
                                 class="w-10 h-10 rounded object-cover border border-[#EDE2D6] shrink-0">
                            <span class="text-xs text-gray-400">#{{ $p->id }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $p->nama_produk }}</div>
                            <div class="text-xs text-gray-500">{{ $p->kategori->nama_kategori ?? '-' }}</div>
                            <p class="text-xs text-gray-400 mt-0.5 line-clamp-1 max-w-xs"
                               title="{{ $p->deskripsi_singkat ?? $p->deskripsi_lengkap }}">
                                {{ \Illuminate\Support\Str::limit($p->deskripsi_singkat ?: $p->deskripsi_lengkap ?: 'Belum ada deskripsi', 65) }}
                            </p>
                        </td>
                        <td class="px-4 py-3">Rp {{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $p->stok_harian }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $p->is_tersedia ? 'bg-[#2F8F64]/15 text-[#2F8F64]' : 'bg-gray-200 text-gray-600' }}">
                                {{ $p->is_tersedia ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="button"
                                        @click="openImageModal({
                                            id: {{ $p->id }},
                                            nama: @js($p->nama_produk),
                                            url: @js($p->gambar_url),
                                            hasCustom: {{ $p->gambar_updated_at ? 'true' : 'false' }},
                                            uploadUrl: @js(route('admin.produk.gambar.update', $p)),
                                            deleteUrl: @js(route('admin.produk.gambar.destroy', $p))
                                        })"
                                        title="Kelola Gambar Produk"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#1659A7] text-xs font-medium transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Gambar</span>
                                </button>
                                <a href="{{ route('admin.produk.index', ['edit' => $p->id]) }}" class="text-[#6B3318] hover:underline text-xs font-medium">Edit</a>
                                <form method="POST" action="{{ route('admin.produk.destroy', $p) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 hover:underline text-xs font-medium cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Modal CRUD Gambar Produk (Preview + Upload/Ganti + Hapus) -->
<div x-show="imgModal.open"
     x-cloak
     @keydown.escape.window="closeImageModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
    <div @click.outside="closeImageModal()" class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <div>
                <h3 class="font-semibold text-base text-[#1659A7]">Kelola Gambar Produk</h3>
                <p class="text-xs text-gray-500" x-text="imgModal.nama"></p>
            </div>
            <button type="button" @click="closeImageModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <!-- Preview Foto Saat Ini / Foto Baru yang Dipilih -->
        <div class="bg-gray-50 border rounded-xl p-3 flex justify-center">
            <img :src="imgModal.previewUrl"
                 :alt="imgModal.nama"
                 class="w-48 h-48 object-cover rounded-lg shadow-sm bg-white">
        </div>

        <!-- Form Upload / Ganti Gambar -->
        <form method="POST" :action="imgModal.uploadUrl" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">
                    Pilih Foto Baru (JPG/PNG/WebP — otomatis dioptimalkan ke WebP)
                </label>
                <input type="file" name="gambar" accept="image/*" required
                       @change="onFilePicked($event)"
                       class="w-full text-xs border rounded-xl p-2 bg-white">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="closeImageModal()"
                        class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-xs font-medium cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 bg-[#1659A7] hover:bg-[#12488a] text-white rounded-xl text-xs font-medium cursor-pointer">
                    Simpan Gambar
                </button>
            </div>
        </form>

        <!-- Form Hapus Gambar Kustom (Hanya muncul jika sudah ada gambar upload) -->
        <template x-if="imgModal.hasCustom">
            <form method="POST" :action="imgModal.deleteUrl"
                  onsubmit="return confirm('Hapus gambar kustom produk ini?')"
                  class="pt-3 border-t flex justify-between items-center">
                @csrf
                @method('DELETE')
                <span class="text-xs text-gray-500">Kembalikan ke gambar bawaan?</span>
                <button type="submit"
                        class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-lg text-xs font-medium cursor-pointer">
                    Hapus Gambar
                </button>
            </form>
        </template>
    </div>
</div>
</div>

<script>
function produkImageManager() {
    return {
        imgModal: { open: false, id: null, nama: '', previewUrl: '', objectUrl: null, hasCustom: false, uploadUrl: '', deleteUrl: '' },
        openImageModal(item) {
            if (this.imgModal.objectUrl) {
                URL.revokeObjectURL(this.imgModal.objectUrl);
            }
            this.imgModal = {
                open: true,
                id: item.id,
                nama: item.nama,
                previewUrl: item.url,
                objectUrl: null,
                hasCustom: item.hasCustom,
                uploadUrl: item.uploadUrl,
                deleteUrl: item.deleteUrl
            };
        },
        closeImageModal() {
            if (this.imgModal.objectUrl) {
                URL.revokeObjectURL(this.imgModal.objectUrl);
            }
            this.imgModal.open = false;
            this.imgModal.objectUrl = null;
        },
        onFilePicked(event) {
            const file = event.target.files[0];
            if (file) {
                if (this.imgModal.objectUrl) {
                    URL.revokeObjectURL(this.imgModal.objectUrl);
                }
                const url = URL.createObjectURL(file);
                this.imgModal.objectUrl = url;
                this.imgModal.previewUrl = url;
            }
        }
    };
}
</script>
@endsection