<?php

namespace App\Http\Requests;

use App\Services\WhatsAppService;
use Illuminate\Foundation\Http\FormRequest;

class PublicCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('no_whatsapp')) {
            $this->merge([
                'no_whatsapp' => WhatsAppService::normalizePhone((string) $this->input('no_whatsapp')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'min:2', 'max:120'],
            'no_whatsapp' => ['required', 'string', 'regex:/^628[1-9][0-9]{7,12}$/'],
            'tipe_pesanan' => ['required', 'in:preorder,kurir'],
            'waktu_ambil' => ['required_if:tipe_pesanan,preorder', 'nullable', 'date'],
            'alamat' => ['required_if:tipe_pesanan,kurir', 'nullable', 'string', 'min:10', 'max:500'],
            'metode_pembayaran' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_roti_id' => ['required', 'integer', 'distinct', 'exists:produk_rotis,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min' => 'Nama lengkap minimal 2 karakter.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_whatsapp.regex' => 'Masukkan nomor WhatsApp Indonesia yang valid (contoh: 081234567890 atau 6281234567890).',
            'tipe_pesanan.in' => 'Pilih tipe pesanan yang tersedia.',
            'waktu_ambil.required_if' => 'Waktu pengambilan di toko wajib diisi untuk pesanan Ambil di Toko / Pre-order.',
            'waktu_ambil.date' => 'Format waktu pengambilan tidak valid.',
            'alamat.required_if' => 'Alamat pengiriman lengkap wajib diisi (minimal 10 karakter) untuk layanan kurir.',
            'alamat.min' => 'Alamat pengiriman lengkap minimal 10 karakter.',
            'metode_pembayaran.in' => 'Pilih metode pembayaran Tunai, QRIS, atau Transfer.',
            'items.required' => 'Keranjang masih kosong. Pilih minimal satu produk roti terlebih dahulu.',
            'items.min' => 'Keranjang masih kosong. Pilih minimal satu produk roti terlebih dahulu.',
        ];
    }
}
