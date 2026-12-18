<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksis';

    public const STATUS_OMZET_SAH = [
        'masuk_antrean',
        'diproses',
        'siap_diambil',
        'dikirim',
        'selesai',
    ];

    protected $fillable = [
        'nomor_invoice',
        'kode_tracking',
        'user_id',
        'pelanggan_id',
        'tipe_pesanan',
        'metode_pengiriman',
        'status_pesanan',
        'metode_pembayaran',
        'waktu_ambil',
        'alamat_pengiriman',
        'info_operasional',
        'catatan',
        'total_item',
        'total_harga',
        'nominal_dp',
        'sisa_tagihan',
        'status_pembayaran',
        'nominal_bayar',
        'kembalian',
        'payment_url',
        'snap_token',
        'qris_url',
        'qris_string',
        'midtrans_transaction_id',
        'dp_paid_at',
        'bukti_dp',
        'batas_bayar_dp',
    ];

    protected $casts = [
        'waktu_ambil' => 'datetime',
        'batas_bayar_dp' => 'datetime',
        'dp_paid_at' => 'datetime',
        'total_item' => 'integer',
        'total_harga' => 'decimal:2',
        'nominal_dp' => 'decimal:2',
        'sisa_tagihan' => 'decimal:2',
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

    public static function statusFilterOptions(): array
    {
        return [
            'menunggu_dp'   => 'Menunggu Pembayaran DP',
            'masuk_antrean' => 'Masuk Antrean Dapur',
            'diproses'      => 'Sedang Dibuat / Baking',
            'siap_diambil'  => 'Ready / Siap Diambil',
            'dikirim'       => 'Sedang Diantar Kurir',
            'selesai'       => 'Selesai',
            'batal'         => 'Dibatalkan',
        ];
    }
}
