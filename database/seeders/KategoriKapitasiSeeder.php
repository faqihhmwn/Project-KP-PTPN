<?php

namespace Database\Seeders;

use App\Models\KategoriKapitasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * ID 1-9 dipakai langsung oleh KapitasiExport, jadi tidak boleh bergeser.
 */
class KategoriKapitasiSeeder extends Seeder
{
    private const DATA = [
        1 => 'REIMBURSE, DLL',
        2 => 'COVID 19',
        3 => 'OPTIK',
        4 => 'DOKTER GIGI',
        5 => 'PBF',
        6 => 'APOTEK',
        7 => 'LAB',
        8 => 'PMK',
        9 => 'RUMAH SAKIT',
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $id => $nama) {
                KategoriKapitasi::updateOrCreate(['id' => $id], ['nama' => $nama]);
            }
        });
    }
}
