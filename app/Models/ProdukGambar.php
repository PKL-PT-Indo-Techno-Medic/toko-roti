<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukGambar extends Model
{
    protected $table = 'produk_gambars';

    protected $fillable = [
        'produk_roti_id',
        'mime_type',
        'data_base64',
        'file_size',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function produkRoti()
    {
        return $this->belongsTo(ProdukRoti::class, 'produk_roti_id');
    }
}
