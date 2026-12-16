<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PengaturanToko extends Model
{
    protected $table = 'pengaturan_tokos';

    protected $fillable = ['kunci', 'nilai', 'keterangan'];

    public static function getValue(string $kunci, mixed $default = null): mixed
    {
        return Cache::remember("pengaturan_toko.{$kunci}", 300, function () use ($kunci, $default) {
            return static::where('kunci', $kunci)->value('nilai') ?? $default;
        });
    }

    public static function setValue(string $kunci, mixed $nilai, ?string $keterangan = null): void
    {
        static::updateOrCreate(
            ['kunci' => $kunci],
            array_filter([
                'nilai' => (string) $nilai,
                'keterangan' => $keterangan,
            ], fn ($v) => $v !== null)
        );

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
        return max(5, (int) static::getValue('batas_bayar_dp_menit', 30));
    }
}
