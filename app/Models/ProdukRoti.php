<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProdukRoti extends Model
{
    use SoftDeletes;

    protected $table = 'produk_rotis';

    protected $fillable = [
        'kategori_id',
        'nama_produk',
        'harga_jual',
        'stok_harian',
        'is_tersedia',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'stok_harian' => 'integer',
        'is_tersedia' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id')->withTrashed();
    }

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_roti_id');
    }

    // Accessor: panggil $produk->gambar_url di Blade
    public function getGambarUrlAttribute(): string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $relative = "images/produk/{$this->id}.{$ext}";
            if (file_exists(public_path($relative))) {
                return asset($relative);
            }
        }

        return asset('images/produk/default-roti.svg');
    }
}