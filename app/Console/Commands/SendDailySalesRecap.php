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
            ->whereIn('status_pesanan', ['diproses', 'siap_diambil', 'selesai'])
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

        SendWhatsAppJob::dispatch(
            null,
            config('services.whatsapp.owner_number'),
            'rekap_harian',
            $pesan
        );

        $this->info('Job rekap harian berhasil dimasukkan ke antrean WhatsApp.');

        return self::SUCCESS;
    }
}