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
        'estimasi_jam_buat',
        'bisa_dibuat_po',
        'gambar_updated_at',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'stok_harian' => 'integer',
        'is_tersedia' => 'boolean',
        'is_featured' => 'boolean',
        'estimasi_jam_buat' => 'integer',
        'bisa_dibuat_po' => 'boolean',
        'gambar_updated_at' => 'datetime',
    ];

    protected $appends = ['gambar_url'];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id')->withTrashed();
    }

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_roti_id');
    }

    public function gambar()
    {
        return $this->hasOne(ProdukGambar::class, 'produk_roti_id');
    }

    /**
     * Mengembalikan URL gambar produk terbaik:
     * 1. Gambar kustom hasil upload Admin (tabel produk_gambars)
     * 2. Kolom 'gambar' bawaan database (URL penuh atau path lokal)
     * 3. Aset statis di public/images/produk/{id}.{ext}
     * 4. Fallback SVG inline agar tidak pernah broken image (404)
     */
    public function getGambarUrlAttribute(): string
    {
        if ($this->gambar_updated_at) {
            return route('media.produk', [
                'produk' => $this->id,
                'v'      => $this->gambar_updated_at->timestamp,
            ]);
        }

        $rawGambar = $this->attributes['gambar'] ?? null;
        if (! empty($rawGambar)) {
            if (
                str_starts_with($rawGambar, 'http://')
                || str_starts_with($rawGambar, 'https://')
                || str_starts_with($rawGambar, 'data:')
            ) {
                return $rawGambar;
            }

            $cleanPath = ltrim($rawGambar, '/');
            foreach ([$cleanPath, "storage/{$cleanPath}", "images/{$cleanPath}", "images/produk/{$cleanPath}"] as $candidate) {
                if (file_exists(public_path($candidate))) {
                    return asset($candidate);
                }
            }
        }

        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            $relativePath = "images/produk/{$this->id}.{$ext}";
            if (file_exists(public_path($relativePath))) {
                return asset($relativePath);
            }
        }

        return 'data:image/svg+xml;utf8,'.rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">'
            .'<rect width="400" height="300" fill="#F3F4F6"/>'
            .'<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9CA3AF" font-family="sans-serif" font-size="16">Foto Roti</text>'
            .'</svg>'
        );
    }

    /**
     * Mengembalikan estimasi jam pembuatan efektif (khusus produk atau default toko).
     */
    public function getEstimasiEfektifJamAttribute(): int
    {
        return $this->estimasi_jam_buat ?? PengaturanToko::defaultEstimasiJam();
    }

    /**
     * Status ketersediaan untuk Landing Page:
     * 'tersedia' | 'perlu_dibuat' | 'habis'
     */
    public function getStatusKetersediaanAttribute(): string
    {
        if (! $this->is_tersedia) {
            return 'habis';
        }

        if ($this->stok_harian > 0) {
            return 'tersedia';
        }

        return $this->bisa_dibuat_po ? 'perlu_dibuat' : 'habis';
    }

    /**
     * Menentukan apakah tombol "Tambah ke Keranjang" boleh diklik pelanggan.
     */
    public function getBisaDipesanAttribute(): bool
    {
        return in_array($this->status_ketersediaan, ['tersedia', 'perlu_dibuat'], true);
    }
}
