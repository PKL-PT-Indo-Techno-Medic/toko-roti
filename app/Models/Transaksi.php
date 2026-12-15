<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksis';

    protected $fillable = [
        'nomor_invoice',
        'user_id',
        'pelanggan_id',
        'tipe_pesanan',
        'status_pesanan',
        'metode_pembayaran',
        'waktu_ambil',
        'alamat_pengiriman',
        'total_item',
        'total_harga',
        'nominal_bayar',
        'kembalian',
    ];

    protected $casts = [
        'waktu_ambil' => 'datetime',
        'total_item' => 'integer',
        'total_harga' => 'decimal:2',
        'nominal_bayar' => 'decimal:2',
        'kembalian' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function whatsappLogs()
    {
        return $this->hasMany(WhatsappLog::class, 'transaksi_id');
    }
}
