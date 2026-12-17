<?php

namespace App\Http\Controllers;

use App\Models\ProdukGambar;

class MediaProdukController extends Controller
{
    public function show(int $produk)
    {
        $gambar = ProdukGambar::where('produk_roti_id', $produk)->first();
        abort_unless($gambar, 404);

        $binary = base64_decode($gambar->data_base64, true);
        abort_if($binary === false, 404);

        return response($binary, 200, [
            'Content-Type'      => $gambar->mime_type,
            'Content-Length'    => strlen($binary),
            // Cache permanen di Browser & Edge CDN Vercel (cache otomatis pecah lewat ?v=timestamp)
            'Cache-Control'     => 'public, max-age=31536000, immutable',
            'CDN-Cache-Control' => 'public, s-maxage=31536000, immutable',
        ]);
    }
}
