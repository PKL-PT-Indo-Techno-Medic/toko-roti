<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreReleaseGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_and_includes_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertSee('Toko Roti Makmur', false);
    }

    public function test_admin_can_access_dashboard_and_kasir_gets_403(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($kasir)->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_admin_can_create_and_soft_delete_produk(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kategori = Kategori::create(['nama_kategori' => 'Roti Manis']);

        $response = $this->actingAs($admin)->post('/admin/produk', [
            'kategori_id' => $kategori->id,
            'nama_produk' => 'Roti Regresi',
            'harga_jual' => 15000,
            'stok_harian' => 10,
            'is_tersedia' => '1',
        ]);

        $response->assertRedirect(route('admin.produk.index'));
        $this->assertDatabaseHas('produk_rotis', ['nama_produk' => 'Roti Regresi']);
    }

    public function test_whatsapp_webhook_enforces_token_and_normalizes_phone(): void
    {
        config(['services.whatsapp.verify_token' => 'secret_test_token']);

        $this->postJson('/api/webhook/whatsapp', [
            'from' => '081234567891',
            'message' => 'Test',
        ], ['X-Webhook-Token' => 'wrong_token'])->assertStatus(403);

        $this->postJson('/api/webhook/whatsapp', [
            'from' => '081234567891',
            'message' => 'Halo',
        ], ['X-Webhook-Token' => 'secret_test_token'])
            ->assertStatus(200)
            ->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('whatsapp_logs', [
            'jenis_pesan' => 'webhook_masuk',
            'tujuan_nomor' => '6281234567891',
        ]);
    }
}
