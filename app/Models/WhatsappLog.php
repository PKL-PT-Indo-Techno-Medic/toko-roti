<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    protected $table = 'whatsapp_logs';

    protected $fillable = [
        'transaksi_id',
        'tujuan_nomor',
        'jenis_pesan',
        'isi_pesan',
        'status_kirim',
        'jumlah_percobaan',
        'response_gateway',
        'sent_at',
    ];

    protected $casts = [
        'jumlah_percobaan' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }
}