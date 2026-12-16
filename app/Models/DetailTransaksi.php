<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetailTransaksi extends Model
{
    protected $table = 'detail_transaksis';

    protected $fillable = [
        'transaksi_id',
        'produk_roti_id',
        'jumlah',
        'harga_satuan',
        'subtotal',
        'jumlah_dari_stok',
        'jumlah_perlu_dibuat',
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'harga_satuan' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'jumlah_dari_stok' => 'integer',
        'jumlah_perlu_dibuat' => 'integer',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function produkRoti()
    {
        return $this->belongsTo(ProdukRoti::class, 'produk_roti_id')->withTrashed();
    }
}
