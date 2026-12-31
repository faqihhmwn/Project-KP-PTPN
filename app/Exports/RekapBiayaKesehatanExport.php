<?php

namespace App\Exports;

use App\Models\BiayaTersedia;
use App\Services\RekapBiayaService;

/**
 * Rekap biaya kesehatan Regional, ditambah anggaran dan persentase pemakaiannya.
 */
class RekapBiayaKesehatanExport extends RekapTahunanExport
{
    protected const KOLOM_TERAKHIR = 'M';

    protected const BARIS_TOTAL = 15;

    protected const GABUNG = ['A1:A2', 'B1:J1', 'M1:M2'];

    public function array(): array
    {
        $rekap = RekapBiayaService::regional();
        $perBulan = $rekap->perBulan($this->tahun);

        // Kategori 1-9 adalah biaya riil; 10 dan 11 berdiri sendiri di luar judul "REAL BIAYA"
        $kategori = $this->namaKategori($rekap, 1, 11);
        $ids = $kategori->keys()->all();

        $total = $this->totalSetahun($perBulan, $ids);
        $anggaran = BiayaTersedia::where('tahun', $this->tahun)->whereIn('kategori_biaya_id', $ids)->pluck('total_tersedia', 'kategori_biaya_id');
        $tersedia = array_map(fn ($id) => (int) ($anggaran[$id] ?? 0), $ids);

        // Kolom terakhir setiap baris berisi jumlah seluruh kategori
        $total[] = array_sum($total);
        $tersedia[] = array_sum($tersedia);

        return [
            ['REKAP PER BULAN', ...array_fill(0, 9, 'REAL BIAYA'), '', '', 'TOTAL BIAYA KESEHATAN'],
            ['', ...$kategori->values(), ''],
            ...$this->barisBulanan($perBulan, $ids),
            ['TOTAL', ...$total],
            ['JUMLAH', ...$tersedia],
            ['REKAP 1 TAHUN', ...array_map($this->persentase(...), $total, $tersedia)],
        ];
    }

    public function title(): string
    {
        return 'Rekap Biaya Kesehatan';
    }

    private function persentase(int $realisasi, int $tersedia): string
    {
        return ($tersedia > 0 ? round($realisasi / $tersedia * 100, 2) : 0).'%';
    }
}
