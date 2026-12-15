<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_cannot_access_admin_master_data_routes(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)->get('/admin/kategoris')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/produk')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/users')->assertForbidden();
        $this->actingAs($kasir)->get('/admin/pelanggans')->assertForbidden();
    }

    public function test_admin_can_crud_kategori_and_cannot_delete_category_with_products(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/admin/kategoris', ['nama_kategori' => 'Croissant'])
            ->assertRedirect(route('admin.kategoris.index'));

        $kategori = Kategori::where('nama_kategori', 'Croissant')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/kategoris/{$kategori->id}", ['nama_kategori' => 'Pastry Premium'])
            ->assertRedirect(route('admin.kategoris.index'));

        $this->assertDatabaseHas('kategoris', ['id' => $kategori->id, 'nama_kategori' => 'Pastry Premium']);

        ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Butter Croissant',
            'harga_jual' => 18000,
            'stok_harian' => 5,
            'is_tersedia' => true,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/kategoris/{$kategori->id}")
            ->assertRedirect(route('admin.kategoris.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('kategoris', ['id' => $kategori->id]);

        $emptyKat = Kategori::create(['nama_kategori' => 'Kategori Kosong']);
        $this->actingAs($admin)
            ->delete("/admin/kategoris/{$emptyKat->id}")
            ->assertRedirect(route('admin.kategoris.index'))
            ->assertSessionHas('status');

        $this->assertSoftDeleted('kategoris', ['id' => $emptyKat->id]);
    }

    public function test_admin_can_crud_produk_roti_with_image_upload(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);

        $fakeImage = UploadedFile::fake()->image('roti.png', 200, 200);

        $this->actingAs($admin)
            ->post('/admin/produk', [
                'kategori_id' => $kategori->id,
                'nama_produk' => 'Roti Matcha Spesial',
                'deskripsi_singkat' => 'Roti lembut rasa matcha',
                'harga_jual' => 16000,
                'stok_harian' => 20,
                'is_tersedia' => '1',
                'gambar_file' => $fakeImage,
            ])
            ->assertRedirect(route('admin.produk.index'));

        $produk = ProdukRoti::where('nama_produk', 'Roti Matcha Spesial')->firstOrFail();
        $expectedPath = public_path("images/produk/{$produk->id}.png");

        $this->assertSame("/images/produk/{$produk->id}.png", $produk->gambar);
        $this->assertFileExists($expectedPath);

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

        if (File::exists($expectedPath)) {
            File::delete($expectedPath);
        }
    }

    public function test_admin_can_manage_users_and_cannot_deactivate_or_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Kasir Baru',
                'email' => 'kasir.baru@tokoroti.test',
                'role' => 'kasir',
                'is_active' => '1',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $kasir = User::where('email', 'kasir.baru@tokoroti.test')->firstOrFail();

        $this->actingAs($admin)
            ->patch("/admin/users/{$kasir->id}/toggle-active")
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($kasir->fresh()->is_active);

        $this->actingAs($admin)
            ->patch("/admin/users/{$admin->id}/toggle-active")
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->delete("/admin/users/{$kasir->id}")
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $kasir->id]);
    }

    public function test_admin_can_view_and_update_pelanggan_and_see_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $pelanggan = Pelanggan::create([
            'nama' => 'Budi Santoso',
            'no_whatsapp' => '6281234567890',
            'alamat' => 'Jl. Merdeka No. 10',
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-20261215-7777',
            'user_id' => null,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'qris',
            'total_item' => 2,
            'total_harga' => 40000,
            'nominal_bayar' => 40000,
            'kembalian' => 0,
        ]);

        $this->actingAs($admin)
            ->get('/admin/pelanggans')
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->actingAs($admin)
            ->get("/admin/pelanggans/{$pelanggan->id}")
            ->assertOk()
            ->assertSee('INV-20261215-7777');

        $this->actingAs($admin)
            ->put("/admin/pelanggans/{$pelanggan->id}", [
                'nama' => 'Budi Santoso Updated',
                'no_whatsapp' => '081299998888',
                'alamat' => 'Jl. Asia Afrika No. 99',
            ])
            ->assertRedirect(route('admin.pelanggans.show', $pelanggan));

        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
            'nama' => 'Budi Santoso Updated',
            'no_whatsapp' => '6281299998888',
        ]);
    }
}
