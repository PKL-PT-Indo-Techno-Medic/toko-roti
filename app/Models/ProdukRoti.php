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
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'stok_harian' => 'integer',
        'is_tersedia' => 'boolean',
        'is_featured' => 'boolean',
        'estimasi_jam_buat' => 'integer',
        'bisa_dibuat_po' => 'boolean',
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
                || str_starts_with($this->gambar, 'https://')) {
                return $this->gambar;
            }

            $relative = ltrim($this->gambar, '/');
            if (file_exists(public_path($relative))) {
                return '/'.$relative;
            }

            $dotPos = strrpos($relative, '.');
            if ($dotPos !== false) {
                $base = substr($relative, 0, $dotPos);
                foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
                    $candidate = "{$base}.{$ext}";
                    if (file_exists(public_path($candidate))) {
                        return '/'.$candidate;
                    }
                }
            }
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $relative = "images/produk/{$this->id}.{$ext}";
            if (file_exists(public_path($relative))) {
                return '/'.$relative;
            }
        }

        return '/images/produk/4.jpg';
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
