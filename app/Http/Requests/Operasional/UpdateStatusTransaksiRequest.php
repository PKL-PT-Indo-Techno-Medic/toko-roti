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
            'status_pesanan' => ['required', 'in:diproses,siap_diambil,selesai,batal'],
        ];
    }
}
