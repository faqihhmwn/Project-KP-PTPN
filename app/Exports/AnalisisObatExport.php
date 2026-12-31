<?php

namespace App\Exports;

use App\Models\RekapitulasiObat;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnalisisObatExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    /**
     * @param  array  $saring  lihat RekapitulasiObat::scopeAnalisis()
     * @param  int|null  $unitId  Batasi ke satu unit; null berarti semua unit (khusus admin).
     */
    public function __construct(private array $saring, private ?int $unitId = null) {}

    public function title(): string
    {
        return 'Analisis Obat';
    }

    public function query()
    {
        return RekapitulasiObat::analisis($this->saring, $this->unitId);
    }

    public function headings(): array
    {
        return ['Tanggal', 'Nama Obat', 'Jenis Obat', 'Stok Awal', 'Jumlah Masuk', 'Jumlah Keluar', 'Sisa Stok', 'Unit'];
    }

    /**
     * @param  RekapitulasiObat  $rekap
     */
    public function map($rekap): array
    {
        return [
            Carbon::parse($rekap->tanggal)->format('d-m-Y'),
            $rekap->obat->nama_obat ?? '-',
            $rekap->obat->jenis_obat ?? '-',
            $rekap->stok_awal,
            $rekap->jumlah_masuk,
            $rekap->jumlah_keluar,
            $rekap->sisa_stok,
            $rekap->unit->nama ?? '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']]],
        ];
    }
}
