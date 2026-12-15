<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppJob;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WhatsappLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_kasir_can_view_whatsapp_logs_and_filter(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => '6281234567891',
            'jenis_pesan' => 'struk_pembelian',
            'isi_pesan' => 'Struk pesan gagal',
            'status_kirim' => 'gagal',
            'jumlah_percobaan' => 3,
        ]);

        WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => '6281299998888',
            'jenis_pesan' => 'notif_siap_ambil',
            'isi_pesan' => 'Sudah siap diambil',
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'sent_at' => now(),
        ]);

        $this->actingAs($kasir)
            ->get('/operasional/whatsapp-logs?status=gagal')
            ->assertOk()
            ->assertSee('Struk pesan gagal')
            ->assertDontSee('Sudah siap diambil');
    }

    public function test_retry_requeues_failed_log_and_rejects_sent_or_inbound_webhook(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $failed = WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => '6281234567891',
            'jenis_pesan' => 'struk_pembelian',
            'isi_pesan' => 'Struk retry',
            'status_kirim' => 'gagal',
            'jumlah_percobaan' => 2,
        ]);

        $sent = WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => '6281234567892',
            'jenis_pesan' => 'struk_pembelian',
            'isi_pesan' => 'Struk terkirim',
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'sent_at' => now(),
        ]);

        $inbound = WhatsappLog::create([
            'transaksi_id' => null,
            'tujuan_nomor' => '6281234567893',
            'jenis_pesan' => 'webhook_masuk',
            'isi_pesan' => 'Balasan pelanggan',
            'status_kirim' => 'terkirim',
            'jumlah_percobaan' => 1,
            'sent_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/operasional/whatsapp-logs/{$failed->id}/retry")
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('antrean', $failed->fresh()->status_kirim);
        Queue::assertPushed(SendWhatsAppJob::class, 1);

        $this->actingAs($admin)
            ->post("/operasional/whatsapp-logs/{$sent->id}/retry")
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post("/operasional/whatsapp-logs/{$inbound->id}/retry")
            ->assertSessionHas('error');

        Queue::assertPushed(SendWhatsAppJob::class, 1);
    }

    public function test_retry_all_failed_requeues_only_failed_outbound_logs(): void
    {
        Queue::fake();

        $kasir = User::factory()->create(['role' => 'kasir', 'is_active' => true]);

        $log1 = WhatsappLog::create([
            'tujuan_nomor' => '6281234567891',
            'jenis_pesan' => 'struk_pembelian',
            'isi_pesan' => 'Gagal 1',
            'status_kirim' => 'gagal',
            'jumlah_percobaan' => 3,
        ]);

        $log2 = WhatsappLog::create([
            'tujuan_nomor' => '6281234567892',
            'jenis_pesan' => 'notif_siap_ambil',
            'isi_pesan' => 'Gagal 2',
            'status_kirim' => 'gagal',
            'jumlah_percobaan' => 1,
        ]);

        $this->actingAs($kasir)
            ->post('/operasional/whatsapp-logs/retry-all-failed')
            ->assertRedirect(route('operasional.whatsapp-logs.index'))
            ->assertSessionHas('status');

        $this->assertSame('antrean', $log1->fresh()->status_kirim);
        $this->assertSame('antrean', $log2->fresh()->status_kirim);
        Queue::assertPushed(SendWhatsAppJob::class, 2);
    }

    public function test_whatsapp_webhook_verify_and_receive_work(): void
    {
        $token = config('services.whatsapp.verify_token');

        $this->get("/api/webhook/whatsapp?hub.mode=subscribe&hub.verify_token={$token}&hub.challenge=CHALLENGE_OK")
            ->assertOk()
            ->assertSee('CHALLENGE_OK');

        $this->postJson('/api/webhook/whatsapp', [
            'from' => '081234567899',
            'message' => 'Pesanan saya sudah sampai, terima kasih!',
        ], ['X-Webhook-Token' => $token])
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('whatsapp_logs', [
            'tujuan_nomor' => '6281234567899',
            'jenis_pesan' => 'webhook_masuk',
            'isi_pesan' => 'Pesanan saya sudah sampai, terima kasih!',
        ]);
    }
}
