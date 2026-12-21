<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdukRotiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kategori_id' => ['required', Rule::exists('kategoris', 'id')->whereNull('deleted_at')],
            'nama_produk' => ['required', 'string', 'max:150'],
            'deskripsi_singkat' => ['nullable', 'string', 'max:255'],
            'deskripsi_lengkap' => ['nullable', 'string', 'max:2000'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_harian' => ['required', 'integer', 'min:0'],
            'is_tersedia' => ['required', 'boolean'],
            'estimasi_jam_buat' => ['nullable', 'integer', 'min:1', 'max:168'],
            'bisa_dibuat_po' => ['nullable', 'boolean'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori roti wajib dipilih.',
            'nama_produk.required' => 'Nama produk wajib diisi.',
            'harga_jual.min' => 'Harga jual tidak boleh bernilai negatif.',
            'stok_harian.min' => 'Stok harian tidak boleh bernilai negatif.',
            'gambar.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'gambar.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
        ];
    }
}
