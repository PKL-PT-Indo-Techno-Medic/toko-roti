<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsAppJob;
use App\Models\ProdukRoti;
use App\Models\Transaksi;
use Illuminate\Console\Command;

class SendDailySalesRecap extends Command
{
    protected $signature = 'tokoroti:send-daily-recap';
    protected $description = 'Kirim rekap penjualan harian ke WhatsApp Owner';

    public function handle(): int
    {
        $today = now()->toDateString();

        $trxHariIni = Transaksi::whereDate('created_at', $today)
            ->whereIn('status_pesanan', Transaksi::STATUS_OMZET_SAH)
            ->get();

        $jumlahTransaksi = $trxHariIni->count();
        $totalItem = $trxHariIni->sum('total_item');
        $omzet = $trxHariIni->sum('total_harga');

        $stokList = ProdukRoti::orderBy('stok_harian')
            ->get()
            ->map(fn ($p) => "- {$p->nama_produk}: {$p->stok_harian}")
            ->implode("\n");

        $pesan = "REKAP HARIAN TOKO ROTI MAKMUR SEJAHTERA ABADI\n"
            ."Tanggal: ".now()->format('d/m/Y')."\n"
            ."Transaksi Sah: {$jumlahTransaksi}\n"
            ."Total Item Terjual: {$totalItem}\n"
            ."Omzet Tercatat: Rp ".number_format($omzet, 0, ',', '.')."\n\n"
            ."Sisa Stok Harian:\n{$stokList}";

        $ownerNumber = trim((string) config('services.whatsapp.owner_number', ''));
        if ($ownerNumber === '') {
            $this->warn('WHATSAPP_OWNER_NUMBER belum diatur di .env. Rekap harian tidak dikirim.');

            return self::SUCCESS;
        }

        SendWhatsAppJob::dispatch(
            null,
            $ownerNumber,
            'rekap_harian',
            $pesan
        );

        $this->info('Job rekap harian berhasil dimasukkan ke antrean WhatsApp.');

        return self::SUCCESS;
    }
}