<?php

namespace App\Http\Requests\Operasional;

use App\Services\WhatsAppService;
use Illuminate\Foundation\Http\FormRequest;

class PosStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawWa = trim((string) $this->input('no_whatsapp', ''));
        if ($rawWa !== '') {
            $this->merge([
                'no_whatsapp' => WhatsAppService::normalizePhone($rawWa),
            ]);
        }

        if ($this->has('items') && is_array($this->input('items'))) {
            $filtered = collect($this->input('items'))
                ->filter(fn ($row) => is_array($row) && (int) ($row['jumlah'] ?? 0) > 0)
                ->values()
                ->all();
            $this->merge(['items' => $filtered]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['nullable', 'string', 'min:2', 'max:120'],
            'no_whatsapp' => ['nullable', 'string', 'regex:/^628[1-9][0-9]{7,12}$/'],
            'tipe_pesanan' => ['required', 'in:langsung,preorder,kurir'],
            'waktu_ambil' => ['required_if:tipe_pesanan,preorder', 'nullable', 'date'],
            'alamat' => ['required_if:tipe_pesanan,kurir', 'nullable', 'string', 'min:10', 'max:500'],
            'metode_pembayaran' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['nullable', 'numeric', 'min:0'],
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
            'no_whatsapp.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'waktu_ambil.required_if' => 'Waktu ambil wajib diisi untuk pesanan pre-order.',
            'alamat.required_if' => 'Alamat pengiriman wajib diisi untuk layanan kurir.',
            'items.required' => 'Pilih minimal 1 produk roti untuk membuat transaksi.',
            'items.min' => 'Pilih minimal 1 produk roti untuk membuat transaksi.',
        ];
    }
}
