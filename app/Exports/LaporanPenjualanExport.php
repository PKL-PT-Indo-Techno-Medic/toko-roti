<?php

namespace App\Exports;

use App\Models\Transaksi;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanPenjualanExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    /**
     * @param  Collection<int, Transaksi>  $transaksis
     */
    public function __construct(
        private readonly Collection $transaksis,
    ) {}

    public function collection(): Collection
    {
        return $this->transaksis;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Nomor Invoice',
            'Tanggal',
            'Pelanggan',
            'No. WhatsApp',
            'Kasir / Sumber',
            'Tipe Pesanan',
            'Metode Bayar',
            'Status Pesanan',
            'Total Item',
            'Total Harga (Rp)',
        ];
    }

    /**
     * @param  Transaksi  $row
     * @return array<int, string|int|float>
     */
    public function map(mixed $row): array
    {
        return [
            $row->nomor_invoice,
            $row->created_at?->format('Y-m-d H:i:s') ?? '-',
            $row->pelanggan?->nama ?? 'Pelanggan Umum',
            $row->pelanggan?->no_whatsapp ? '+'.$row->pelanggan->no_whatsapp : '-',
            $row->user?->name ?? 'Web Mandiri',
            ucfirst($row->tipe_pesanan),
            strtoupper($row->metode_pembayaran),
            strtoupper(str_replace('_', ' ', $row->status_pesanan)),
            (int) $row->total_item,
            (float) $row->total_harga,
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
