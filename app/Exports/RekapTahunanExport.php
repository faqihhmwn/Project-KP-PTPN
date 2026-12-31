<?php

namespace App\Exports;

use App\Models\Bulan;
use App\Services\RekapBiayaService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Dasar export rekap biaya setahun: dua baris judul, satu baris per bulan, lalu baris total.
 *
 * Kelas turunan menyusun barisnya; gaya, lebar kolom, dan format angka diatur di sini.
 */
abstract class RekapTahunanExport implements FromArray, WithColumnFormatting, WithColumnWidths, WithStyles, WithTitle
{
    /** Kolom terakhir tabel, dimulai dari A. */
    protected const KOLOM_TERAKHIR = 'H';

    /** Baris total pertama; setelahnya sampai baris terakhir ikut diwarnai. */
    protected const BARIS_TOTAL = 15;

    /** Sel judul yang digabung. */
    protected const GABUNG = [];

    public function __construct(protected int $tahun) {}

    /**
     * Judul kolom kategori dibatasi ke ID ini karena tata letak kolomnya tetap.
     *
     * @return Collection<int, string> ID kategori => nama
     */
    protected function namaKategori(RekapBiayaService $rekap, int $dari, int $sampai): Collection
    {
        return $rekap->kategori()->whereBetween('id', [$dari, $sampai])->pluck('nama', 'id');
    }

    /**
     * Baris Januari sampai Desember; bulan yang belum diisi bernilai nol.
     *
     * @param  array<int>  $kategoriIds
     * @return array<int, array> ID bulan => [nama bulan, ...nominal per kategori, total bulan itu]
     */
    protected function barisBulanan(array $perBulan, array $kategoriIds): array
    {
        return Bulan::orderBy('id')->pluck('nama', 'id')->map(fn ($nama, $id) => [
            $nama,
            ...array_map(fn ($kategoriId) => $perBulan[$id]['kategori'][$kategoriId] ?? 0, $kategoriIds),
            $perBulan[$id]['total'] ?? 0,
        ])->all();
    }

    /**
     * @param  array<int>  $kategoriIds
     * @return array<int, int> total setahun, urut sesuai $kategoriIds
     */
    protected function totalSetahun(array $perBulan, array $kategoriIds): array
    {
        return array_map(fn ($id) => array_sum(array_column(array_column($perBulan, 'kategori'), $id)), $kategoriIds);
    }

    public function styles(Worksheet $sheet): void
    {
        $akhir = static::KOLOM_TERAKHIR;
        $garis = ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]];

        $sheet->getStyle("A1:$akhir".$sheet->getHighestRow())->applyFromArray(['borders' => $garis]);
        $sheet->getStyle("A1:{$akhir}2")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
        ]);
        $sheet->getStyle('A'.static::BARIS_TOTAL.":$akhir".$sheet->getHighestRow())->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF2CC']],
        ]);

        foreach (static::GABUNG as $rentang) {
            $sheet->mergeCells($rentang);
        }
    }

    public function columnWidths(): array
    {
        return ['A' => 20] + array_fill_keys(range('B', static::KOLOM_TERAKHIR), 15);
    }

    public function columnFormats(): array
    {
        return array_fill_keys(range('B', static::KOLOM_TERAKHIR), NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
    }
}
