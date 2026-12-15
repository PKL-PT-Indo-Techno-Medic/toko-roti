<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Pelanggan;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_role_dashboards(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/kasir/dashboard')->assertRedirect('/login');
    }

    public function test_generic_dashboard_redirects_based_on_user_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($kasir)
            ->get('/dashboard')
            ->assertRedirect(route('kasir.dashboard'));
    }

    public function test_admin_can_access_admin_dashboard_and_sees_valid_omzet_excluding_cancelled(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $pelanggan = Pelanggan::create([
            'nama' => 'Pelanggan Uji',
            'no_whatsapp' => '6281234567891',
        ]);

        $kategori = Kategori::create(['nama_kategori' => 'Roti']);
        ProdukRoti::create([
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Danish Cokelat',
            'harga_jual' => 19000,
            'stok_harian' => 4,
            'is_tersedia' => true,
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-20261215-1001',
            'user_id' => $kasir->id,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'langsung',
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'tunai',
            'total_item' => 1,
            'total_harga' => 50000,
            'nominal_bayar' => 50000,
            'kembalian' => 0,
        ]);

        Transaksi::create([
            'nomor_invoice' => 'INV-20261215-1002',
            'user_id' => $kasir->id,
            'pelanggan_id' => $pelanggan->id,
            'tipe_pesanan' => 'preorder',
            'status_pesanan' => 'batal',
            'metode_pembayaran' => 'qris',
            'total_item' => 1,
            'total_harga' => 99000,
            'nominal_bayar' => 99000,
            'kembalian' => 0,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin / Owner')
            ->assertSee('Rp 50.000')
            ->assertSee('Danish Cokelat')
            ->assertSee('INV-20261215-1001');

        $this->actingAs($admin)
            ->get('/kasir/dashboard')
            ->assertForbidden();
    }

    public function test_kasir_can_access_kasir_dashboard_but_forbidden_from_admin_dashboard(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($kasir)
            ->get('/kasir/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Operasional Kasir');

        $this->actingAs($kasir)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_inactive_users_are_logged_out_and_blocked_from_dashboards(): void
    {
        $inactive = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $this->actingAs($inactive)
            ->get('/admin/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
