<?php

namespace App\Http\Requests\Operasional;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStatusTransaksiRequest extends FormRequest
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
        return [
            'status_pesanan'   => ['required', 'in:masuk_antrean,diproses,siap_diambil,dikirim,selesai,batal'],
            'waktu_ambil'      => ['nullable', 'date'],
            'info_operasional' => ['nullable', 'string', 'max:255'],
        ];
    }
}
