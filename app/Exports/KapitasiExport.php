<?php

namespace App\Exports;

use App\Services\RekapBiayaService;

class KapitasiExport extends RekapTahunanExport
{
    protected const KOLOM_TERAKHIR = 'M';

    // Satu baris lebih bawah dari rekap lain karena ada baris saldo awal
    protected const BARIS_TOTAL = 16;

    protected const GABUNG = ['A1:A2', 'B1:B2', 'C1:K1', 'L1:L2', 'M1:M2'];

    public function array(): array
    {
        $rekap = RekapBiayaService::kapitasi();
        $perBulan = $rekap->perBulan($this->tahun);
        $kategori = $this->namaKategori($rekap, 1, 9);
        $total = $this->totalSetahun($perBulan, $kategori->keys()->all());
        ['awal' => $saldoAwal, 'danaMasuk' => $danaMasuk, 'sisa' => $sisa] = $rekap->saldoKapitasi($this->tahun);

        $baris = [];
        foreach ($this->barisBulanan($perBulan, $kategori->keys()->all()) as $bulanId => $isi) {
            $namaBulan = array_shift($isi);
            $baris[] = [$namaBulan, $danaMasuk[$bulanId] ?? 0, ...$isi, $sisa[$bulanId]];
        }

        return [
            ['BULAN', 'DANA MASUK', ...array_fill(0, 9, 'PEMBAYARAN'), 'Total Pembayaran Menggunakan Biaya Kapitasi', 'SISA SALDO KAPITASI'],
            ['', '', ...$kategori->values(), '', ''],
            [...array_fill(0, 12, ''), $saldoAwal],
            ...$baris,
            ['TOTAL BIAYA', array_sum($danaMasuk), ...$total, array_sum($total), end($sisa)],
        ];
    }

    public function title(): string
    {
        return 'Biaya Pemakaian Dana Kapitasi';
    }

    public function columnWidths(): array
    {
        return ['M' => 20] + parent::columnWidths();
    }
}
