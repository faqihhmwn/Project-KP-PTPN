<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait MembacaPeriode
{
    /**
     * Bulan dan tahun dari filter halaman; nilai yang tidak wajar diganti periode berjalan.
     *
     * Hasilnya selalu angka karena dipakai juga di dalam JavaScript halaman.
     *
     * @return array{0: int, 1: int}
     */
    protected function periodeDipilih(Request $request): array
    {
        $bulan = filter_var($request->input('bulan'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        $tahun = filter_var($request->input('tahun'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);

        return [$bulan ?: now()->month, $tahun ?: now()->year];
    }
}
