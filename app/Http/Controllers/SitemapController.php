<?php

namespace App\Http\Controllers;

use App\Models\ProdukRoti;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('seo_sitemap_xml', now()->addHours(6), function () {
            $baseUrl = rtrim((string) config('app.url', url('/')), '/');

            $latestUpdate = ProdukRoti::where('is_tersedia', true)->max('updated_at');
            $lastmod = $latestUpdate
                ? \Carbon\Carbon::parse($latestUpdate)->toAtomString()
                : now()->toAtomString();

            // Sertakan daftar gambar produk (Google Image Sitemap) agar foto roti ikut terindeks
            $produks = ProdukRoti::query()
                ->where('is_tersedia', true)
                ->select(['id', 'nama_produk', 'gambar', 'gambar_updated_at', 'updated_at'])
                ->latest('updated_at')
                ->get();

            $imageTags = '';
            foreach ($produks as $produk) {
                $imgUrl = $produk->gambar_url;
                // Hanya masukkan URL HTTP/HTTPS asli (abaikan fallback data:image/svg)
                if (str_starts_with($imgUrl, 'http://') || str_starts_with($imgUrl, 'https://')) {
                    $safeImg = htmlspecialchars($imgUrl, ENT_XML1, 'UTF-8');
                    $safeTitle = htmlspecialchars($produk->nama_produk.' - Toko Roti Makmur Sejahtera Abadi', ENT_XML1, 'UTF-8');
                    $imageTags .= "\n    <image:image>"
                        ."\n      <image:loc>{$safeImg}</image:loc>"
                        ."\n      <image:title>{$safeTitle}</image:title>"
                        ."\n    </image:image>";
                }
            }

            return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url>
    <loc>{$baseUrl}/</loc>
    <lastmod>{$lastmod}</lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>{$imageTags}
  </url>
</urlset>
XML;
        });

        return response($xml, 200, [
            'Content-Type'      => 'application/xml; charset=UTF-8',
            'Cache-Control'     => 'public, max-age=3600',
            'CDN-Cache-Control' => 'public, s-maxage=3600',
        ]);
    }
}
