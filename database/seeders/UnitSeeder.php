<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    private const DATA = [
        'KANDIR_REG_7', 'PALMCO_REG_7', 'KANDIR_BCN', 'SGN', 'BEGE', 'BEKI', 'BUMA',
        'KEDA', 'PATU', 'REPA', 'TUBU', 'WABE', 'WALI', 'KSSL', 'BAJA', 'BEKA',
        'BERI', 'BETA', 'BETU', 'CIMA', 'MULA', 'SULI', 'SUNI', 'TASA', 'TEBE',
        'DBKL', 'KETA', 'PALA', 'PAWI', 'SENA', 'TAPI',
    ];

    public function run(): void
    {
        foreach (self::DATA as $nama) {
            Unit::updateOrCreate(['nama' => $nama]);
        }
    }
}
