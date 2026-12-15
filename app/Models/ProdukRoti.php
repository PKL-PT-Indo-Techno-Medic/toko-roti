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
        'deskripsi_singkat',
        'deskripsi_lengkap',
        'gambar',
        'harga_jual',
        'stok_harian',
        'is_tersedia',
        'is_featured',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'stok_harian' => 'integer',
        'is_tersedia' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id')->withTrashed();
    }

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_roti_id');
    }

    // Accessor: panggil $produk->gambar_url di Blade atau JSON API
    public function getGambarUrlAttribute(): string
    {
        if (is_string($this->gambar) && $this->gambar !== '') {
            if (str_starts_with($this->gambar, 'http://')
                || str_starts_with($this->gambar, 'https://')
                || str_starts_with($this->gambar, '/')) {
                return $this->gambar;
            }

            return asset($this->gambar);
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $relative = "images/produk/{$this->id}.{$ext}";
            if (file_exists(public_path($relative))) {
                return asset($relative);
            }
        }

        return '/assets/figma/product-sourdough-bread.png';
    }
}
