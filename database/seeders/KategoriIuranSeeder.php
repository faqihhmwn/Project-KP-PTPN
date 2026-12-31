<?php

namespace Database\Seeders;

use App\Models\KategoriIuran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * ID 1-6 dipakai langsung oleh BpjsExport, jadi tidak boleh bergeser.
 */
class KategoriIuranSeeder extends Seeder
{
    private const DATA = [
        1 => 'Karyawan III-IV',
        2 => 'Karyawan I-II',
        3 => 'Direksi',
        4 => 'Pensiunan',
        5 => 'Pengacara',
        6 => 'Honorer',
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $id => $nama) {
                KategoriIuran::updateOrCreate(['id' => $id], ['nama' => $nama]);
            }
        });
    }
}
