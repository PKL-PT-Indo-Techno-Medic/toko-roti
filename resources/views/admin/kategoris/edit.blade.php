<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 leading-tight">Edit Kategori Roti</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <form method="POST" action="{{ route('admin.kategoris.update', $kategori) }}">
                    @csrf
                    @method('PUT')
                    @include('admin.kategoris._form', ['kategori' => $kategori, 'submitLabel' => 'Perbarui Kategori'])
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
