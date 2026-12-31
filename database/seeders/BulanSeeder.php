<?php

namespace Database\Seeders;

use App\Models\Bulan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * ID bulan sama dengan nomor bulannya (1-12).
 */
class BulanSeeder extends Seeder
{
    private const DATA = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $id => $nama) {
                Bulan::updateOrCreate(['id' => $id], ['nama' => $nama]);
            }
        });
    }
}
