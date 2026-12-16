<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PengaturanToko extends Model
{
    protected $table = 'pengaturan_tokos';

    protected $fillable = ['kunci', 'nilai', 'keterangan'];

    /**
     * Memuat seluruh pengaturan toko dalam 1 kali query dan menyimpannya di Cache 5 menit.
     */
    public static function allCached(): array
    {
        return Cache::remember('pengaturan_toko.all', 300, function () {
            return static::query()->pluck('nilai', 'kunci')->toArray();
        });
    }

    public static function getValue(string $kunci, mixed $default = null): mixed
    {
        $all = static::allCached();

        return $all[$kunci] ?? $default;
    }

    public static function setValue(string $kunci, mixed $nilai, ?string $keterangan = null): void
    {
        $data = ['nilai' => (string) $nilai];
        if ($keterangan !== null) {
            $data['keterangan'] = $keterangan;
        }

        static::updateOrCreate(['kunci' => $kunci], $data);

        Cache::forget('pengaturan_toko.all');
        Cache::forget("pengaturan_toko.{$kunci}");
    }

    public static function defaultEstimasiJam(): int
    {
        return max(1, (int) static::getValue('estimasi_buat_default_jam', 5));
    }

    public static function persenDp(): int
    {
        return max(10, min(100, (int) static::getValue('persen_dp', 50)));
    }

    public static function batasBayarDpMenit(): int
    {
        return max(1, (int) static::getValue('batas_bayar_dp_menit', 5));
    }
}
