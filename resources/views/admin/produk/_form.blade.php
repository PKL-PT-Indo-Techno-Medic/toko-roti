<div class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <x-input-label for="kategori_id" value="Kategori" />
            <select id="kategori_id" name="kategori_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="">-- Pilih Kategori --</option>
                @foreach ($kategoris as $kat)
                    <option value="{{ $kat->id }}" @selected((string) old('kategori_id', $produk?->kategori_id) === (string) $kat->id)>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('kategori_id')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="nama_produk" value="Nama Produk" />
            <x-text-input id="nama_produk" name="nama_produk" type="text" class="mt-1 block w-full" :value="old('nama_produk', $produk?->nama_produk)" required />
            <x-input-error :messages="$errors->get('nama_produk')" class="mt-2" />
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <x-input-label for="harga_jual" value="Harga Jual (Rp)" />
            <x-text-input id="harga_jual" name="harga_jual" type="number" min="0" step="500" class="mt-1 block w-full" :value="old('harga_jual', $produk ? (int) $produk->harga_jual : '')" required />
            <x-input-error :messages="$errors->get('harga_jual')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="stok_harian" value="Stok Harian" />
            <x-text-input id="stok_harian" name="stok_harian" type="number" min="0" class="mt-1 block w-full" :value="old('stok_harian', $produk?->stok_harian ?? 0)" required />
            <x-input-error :messages="$errors->get('stok_harian')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="deskripsi_singkat" value="Deskripsi Singkat" />
        <x-text-input id="deskripsi_singkat" name="deskripsi_singkat" type="text" class="mt-1 block w-full" :value="old('deskripsi_singkat', $produk?->deskripsi_singkat)" />
        <x-input-error :messages="$errors->get('deskripsi_singkat')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="deskripsi_lengkap" value="Deskripsi Lengkap" />
        <textarea id="deskripsi_lengkap" name="deskripsi_lengkap" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('deskripsi_lengkap', $produk?->deskripsi_lengkap) }}</textarea>
        <x-input-error :messages="$errors->get('deskripsi_lengkap')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="gambar_file" value="Gambar Produk (opsional, JPG/PNG/WEBP maks. 2MB)" />
        @if ($produk)
            <div class="mt-2 mb-2 flex items-center gap-3">
                <img src="{{ $produk->gambar_url }}" alt="{{ $produk->nama_produk }}" class="size-16 rounded-lg object-contain bg-gray-50 border border-gray-200">
                <span class="text-xs text-gray-500">Gambar saat ini</span>
            </div>
        @endif
        <input id="gambar_file" name="gambar_file" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gray-100 file:text-gray-700 hover:file:bg-gray-200" />
        <x-input-error :messages="$errors->get('gambar_file')" class="mt-2" />
    </div>

    <div class="flex flex-wrap gap-6 pt-1">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_tersedia" value="1" class="rounded border-gray-300 text-[#421b11] focus:ring-[#421b11]" @checked(old('is_tersedia', $produk?->is_tersedia ?? true))>
            <span>Produk Tersedia di Katalog</span>
        </label>

        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_featured" value="1" class="rounded border-gray-300 text-[#421b11] focus:ring-[#421b11]" @checked(old('is_featured', $produk?->is_featured ?? false))>
            <span>Tandai Unggulan</span>
        </label>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('admin.produk.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
    </div>
</div>
