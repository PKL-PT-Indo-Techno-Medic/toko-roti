<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    protected $table ='pelanggans';

    protected $fillable = [
        'nama',
        'no_whatsapp',
        'alamat',
    ];

    public function transakis()
    {
        return $this->hasMany(Transaksi::class, 'pelanggan_id');
    }
}
