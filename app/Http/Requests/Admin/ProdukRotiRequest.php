<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdukRotiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $produkId = $this->route('produk')?->id;

        return [
            'kategori_id' => [
                'required',
                'integer',
                Rule::exists('kategoris', 'id')->whereNull('deleted_at'),
            ],
            'nama_produk' => [
                'required',
                'string',
                'min:2',
                'max:150',
                Rule::unique('produk_rotis', 'nama_produk')
                    ->whereNull('deleted_at')
                    ->ignore($produkId),
            ],
            'deskripsi_singkat' => ['nullable', 'string', 'max:300'],
            'deskripsi_lengkap' => ['nullable', 'string', 'max:2000'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_harian' => ['required', 'integer', 'min:0'],
            'is_tersedia' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'gambar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists' => 'Kategori yang dipilih tidak valid.',
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'nama_produk.unique' => 'Nama produk tersebut sudah terdaftar.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'stok_harian.required' => 'Stok harian wajib diisi.',
            'gambar_file.image' => 'File harus berupa gambar (jpg, jpeg, png, atau webp).',
            'gambar_file.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
