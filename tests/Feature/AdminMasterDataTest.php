<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukGambar;
use App\Models\ProdukRoti;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_cannot_access_admin_master_data_routes(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)->get('/admin/kategori')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/produk')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/stok')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/kasir')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/pelanggan')->assertForbidden();
    }

    public function test_admin_can_crud_kategori(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/admin/kategori', ['nama_kategori' => 'Croissant'])
            ->assertRedirect(route('admin.kategori.index'));

        $kategori = Kategori::where('nama_kategori', 'Croissant')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/kategori/{$kategori->id}", ['nama_kategori' => 'Pastry Premium'])
            ->assertRedirect(route('admin.kategori.index'));

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id, 'nama_kategori' => 'Pastry Premium']);

        $this->actingAs($admin)
            ->delete("/admin/kategori/{$kategori->id}")
            ->assertRedirect(route('admin.kategori.index'));

        $this->assertSoftDeleted('kategoris', ['id' => $kategori->id]);
    }

    public function test_admin_can_crud_produk_roti(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);

        $this->actingAs($admin)
            ->post('/admin/produk', [
                'kategori_id' => $kategori->id,
                'nama_produk' => 'Roti Matcha Spesial',
                'harga_jual' => 16000,
                'stok_harian' => 20,
                'is_tersedia' => '1',
            ])
            ->assertRedirect(route('admin.produk.index'));

        $produk = ProdukRoti::where('nama_produk', 'Roti Matcha Spesial')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/produk/{$produk->id}", [
                'kategori_id' => $kategori->id,
                'nama_produk' => 'Roti Matcha Premium',
                'harga_jual' => 18000,
                'stok_harian' => 15,
                'is_tersedia' => '1',
            ])
            ->assertRedirect(route('admin.produk.index'));

        $this->assertDatabaseHas('produk_rotis', [
            'id' => $produk->id,
            'nama_produk' => 'Roti Matcha Premium',
            'stok_harian' => 15,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/produk/{$produk->id}")
            ->assertRedirect(route('admin.produk.index'));

        $this->assertSoftDeleted('produk_rotis', ['id' => $produk->id]);
    }

    public function test_admin_can_manage_kasir_accounts_and_toggle_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/admin/kasir', [
                'name' => 'Kasir Baru',
                'email' => 'kasir.baru@tokoroti.test',
                'password' => 'password123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.kasir.index'));

        $kasir = User::where('email', 'kasir.baru@tokoroti.test')->firstOrFail();

        $this->actingAs($admin)
            ->patch("/admin/kasir/{$kasir->id}/toggle")
            ->assertRedirect(route('admin.kasir.index'));

        $this->assertFalse($kasir->fresh()->is_active);
    }

    public function test_admin_can_crud_pelanggan_and_normalize_whatsapp(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/admin/pelanggan', [
                'nama' => 'Budi Santoso',
                'no_whatsapp' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 10',
            ])
            ->assertRedirect(route('admin.pelanggan.index'));

        $pelanggan = Pelanggan::where('nama', 'Budi Santoso')->firstOrFail();
        $this->assertSame('6281234567890', $pelanggan->no_whatsapp);

        $this->actingAs($admin)
            ->put("/admin/pelanggan/{$pelanggan->id}", [
                'nama' => 'Budi Santoso Updated',
                'no_whatsapp' => '081299998888',
                'alamat' => 'Jl. Asia Afrika No. 99',
            ])
            ->assertRedirect(route('admin.pelanggan.index'));

        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
            'nama' => 'Budi Santoso Updated',
            'no_whatsapp' => '6281299998888',
        ]);
    }

    public function test_admin_can_upload_serve_and_delete_custom_product_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Pastry']);

        $initialFile = UploadedFile::fake()->image('croissant.png', 1000, 800);

        $this->actingAs($admin)
            ->post('/admin/produk', [
                'kategori_id' => $kategori->id,
                'nama_produk' => 'Croissant Mentega',
                'harga_jual' => 22000,
                'stok_harian' => 12,
                'is_tersedia' => '1',
                'gambar' => $initialFile,
            ])
            ->assertRedirect(route('admin.produk.index'));

        $produk = ProdukRoti::where('nama_produk', 'Croissant Mentega')->firstOrFail();
        $this->assertNotNull($produk->gambar_updated_at);
        $this->assertDatabaseHas('produk_gambars', ['produk_roti_id' => $produk->id]);
        $this->assertStringContainsString("/media/produk/{$produk->id}?v=", $produk->gambar_url);

        $mediaResponse = $this->get(route('media.produk', $produk));
        $mediaResponse->assertOk();
        $mediaResponse->assertHeader('Content-Type', 'image/webp');

        $replacementFile = UploadedFile::fake()->image('croissant-new.jpg', 600, 600);
        $this->actingAs($admin)
            ->post(route('admin.produk.gambar.update', $produk), [
                'gambar' => $replacementFile,
            ])
            ->assertRedirect();

        $this->assertSame(1, ProdukGambar::where('produk_roti_id', $produk->id)->count());

        $this->actingAs($admin)
            ->delete(route('admin.produk.gambar.destroy', $produk))
            ->assertRedirect();

        $produk->refresh();
        $this->assertNull($produk->gambar_updated_at);
        $this->assertDatabaseMissing('produk_gambars', ['produk_roti_id' => $produk->id]);
        $this->get(route('media.produk', $produk))->assertNotFound();
    }
}
