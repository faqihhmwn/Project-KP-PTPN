<?php

namespace App\Exports;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Rekapitulasi obat satu unit. Setiap bulan dalam rentang mendapat lembarnya sendiri,
 * dan bulan selalu ditampilkan utuh walau rentangnya hanya mencakup sebagian harinya.
 */
class ObatExport implements WithMultipleSheets
{
    public function __construct(private CarbonInterface $mulai, private CarbonInterface $selesai, private int $unitId) {}

    public function sheets(): array
    {
        $bulan = CarbonPeriod::create($this->mulai->copy()->startOfMonth(), '1 month', $this->selesai);

        return array_map(
            fn ($awalBulan) => new ObatBulananSheet($awalBulan->month, $awalBulan->year, $this->unitId),
            iterator_to_array($bulan, false)
        );
    }
}
