<div class="space-y-4">
    <div>
        <x-input-label for="nama_kategori" value="Nama Kategori" />
        <x-text-input id="nama_kategori" name="nama_kategori" type="text" class="mt-1 block w-full" :value="old('nama_kategori', $kategori?->nama_kategori)" required autofocus />
        <x-input-error :messages="$errors->get('nama_kategori')" class="mt-2" />
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('admin.kategoris.index') }}" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
    </div>
</div>
