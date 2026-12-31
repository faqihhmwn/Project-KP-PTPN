<?php

namespace Database\Seeders;

use App\Models\KategoriBiaya;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * ID 1-11 dipakai langsung oleh RekapBiayaKesehatanExport, jadi tidak boleh bergeser.
 */
class KategoriBiayaSeeder extends Seeder
{
    private const DATA = [
        1 => 'Gol. III-IV',
        2 => 'Gol. I-II',
        3 => 'Kampanye',
        4 => 'Honor, ILA, OS',
        5 => 'Pens. III-IV',
        6 => 'Pens. I-II',
        7 => 'Direksi',
        8 => 'Dekom',
        9 => 'Pengacara',
        10 => 'Transport',
        11 => 'Jml. Biaya Hiperkes',
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $id => $nama) {
                KategoriBiaya::updateOrCreate(['id' => $id], ['nama' => $nama]);
            }
        });
    }
}
