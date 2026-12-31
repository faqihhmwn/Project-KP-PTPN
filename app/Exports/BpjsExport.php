<?php

namespace App\Exports;

use App\Services\RekapBiayaService;

class BpjsExport extends RekapTahunanExport
{
    protected const KOLOM_TERAKHIR = 'H';

    protected const BARIS_TOTAL = 15;

    protected const GABUNG = ['A1:A2', 'B1:G1', 'H1:H2'];

    public function array(): array
    {
        $rekap = RekapBiayaService::bpjs();
        $perBulan = $rekap->perBulan($this->tahun);
        $kategori = $this->namaKategori($rekap, 1, 6);
        $total = $this->totalSetahun($perBulan, $kategori->keys()->all());

        return [
            ['Bulan', ...array_fill(0, 6, 'Jumlah Pembayaran'), 'Jumlah Total'],
            ['', ...$kategori->values()],
            ...$this->barisBulanan($perBulan, $kategori->keys()->all()),
            ['Jumlah', ...$total, array_sum($total)],
        ];
    }

    public function title(): string
    {
        return 'Rekap Iuran BPJS';
    }
}
