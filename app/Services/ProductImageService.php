<?php

namespace App\Services;

use App\Models\ProdukGambar;
use App\Models\ProdukRoti;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProductImageService
{
    /**
     * Mengubah ukuran (maks lebar 800px), mengompres ke WebP (quality 82%),
     * dan menyimpan ke tabel produk_gambars agar 100% permanen di Vercel + Neon.
     */
    public function saveOrReplace(ProdukRoti $produk, UploadedFile $file): ProdukGambar
    {
        $realPath = $file->getRealPath();
        $rawBinary = $realPath ? file_get_contents($realPath) : false;
        if ($rawBinary === false) {
            throw new \RuntimeException('File gambar tidak dapat dibaca.');
        }

        $mimeType = $file->getMimeType() ?: 'image/jpeg';
        $optimizedBinary = $rawBinary;

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
            $source = @imagecreatefromstring($rawBinary);
            if ($source !== false) {
                $origW = imagesx($source);
                $origH = imagesy($source);
                $maxWidth = 800;

                if ($origW > 0 && $origH > 0) {
                    if ($origW > $maxWidth) {
                        $newW = $maxWidth;
                        $newH = max(1, (int) round(($origH / $origW) * $maxWidth));
                    } else {
                        $newW = $origW;
                        $newH = $origH;
                    }

                    $canvas = imagecreatetruecolor($newW, $newH);
                    if ($canvas !== false) {
                        imagealphablending($canvas, false);
                        imagesavealpha($canvas, true);
                        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                        if ($transparent !== false) {
                            imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
                        }

                        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                        ob_start();
                        imagewebp($canvas, null, 82);
                        $webpData = ob_get_clean();

                        imagedestroy($canvas);

                        if (! empty($webpData)) {
                            $optimizedBinary = $webpData;
                            $mimeType = 'image/webp';
                        }
                    }
                }

                imagedestroy($source);
            }
        }

        return DB::transaction(function () use ($produk, $mimeType, $optimizedBinary) {
            $gambar = ProdukGambar::updateOrCreate(
                ['produk_roti_id' => $produk->id],
                [
                    'mime_type'   => $mimeType,
                    'data_base64' => base64_encode($optimizedBinary),
                    'file_size'   => strlen($optimizedBinary),
                ]
            );

            $produk->update(['gambar_updated_at' => now()]);

            return $gambar;
        });
    }

    public function delete(ProdukRoti $produk): void
    {
        DB::transaction(function () use ($produk) {
            ProdukGambar::where('produk_roti_id', $produk->id)->delete();
            $produk->update(['gambar_updated_at' => null]);
        });
    }
}
