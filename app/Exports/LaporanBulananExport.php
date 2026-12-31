<?php

namespace App\Exports;

use App\Enums\JenisLaporan;
use App\Models\LaporanBulanan;
use App\Support\NamaBulan;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export untuk semua laporan bulanan standar. Filter yang kosong berarti "semua".
 */
class LaporanBulananExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    private int $nomor = 0;

    public function __construct(
        private JenisLaporan $jenis,
        private $unitId,
        private $bulan,
        private $tahun,
        private $subkategoriId,
    ) {}

    public function query()
    {
        return LaporanBulanan::with(['unit', 'subkategori'])
            ->where('kategori_id', $this->jenis)
            ->when($this->unitId, fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->when($this->bulan, fn ($query, $bulan) => $query->where('bulan', $bulan))
            ->when($this->tahun, fn ($query, $tahun) => $query->where('tahun', $tahun))
            ->when($this->subkategoriId, fn ($query, $id) => $query->where('subkategori_id', $id))
            ->orderBy('id');
    }

    public function headings(): array
    {
        $subkategori = match ($this->jenis) {
            JenisLaporan::Penyakit, JenisLaporan::Opname => "Subkategori ({$this->jenis->judul()})",
            default => 'Subkategori',
        };

        return ['No', 'Unit', $subkategori, 'Jumlah', 'Bulan', 'Tahun'];
    }

    /**
     * @param  LaporanBulanan  $laporan
     */
    public function map($laporan): array
    {
        return [
            ++$this->nomor,
            $laporan->unit->nama ?? 'N/A',
            $laporan->subkategori->nama ?? 'N/A',
            $laporan->jumlah,
            NamaBulan::dari($laporan->bulan),
            $laporan->tahun,
        ];
    }

    public function styles(Worksheet $sheet): void
    {
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F'.$sheet->getHighestRow())->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }
}
