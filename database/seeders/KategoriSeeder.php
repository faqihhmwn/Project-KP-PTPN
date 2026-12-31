<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Kategori laporan. ID-nya dipakai langsung oleh controller dan export, termasuk
 * ID 21 untuk Kategori Khusus (ID 16-20 memang tidak ada).
 */
class KategoriSeeder extends Seeder
{
    private const DATA = [
        1 => 'KEPENDUDUKAN',
        2 => 'PENYAKIT',
        3 => 'OPNAME',
        4 => 'PENYAKIT KRONIS',
        5 => 'KONSULTASI KLINIK',
        6 => 'CUTI SAKIT',
        7 => 'PESERTA KB',
        8 => 'METODE KB',
        9 => 'KEHAMILAN',
        10 => 'IMUNISASI',
        11 => 'KEMATIAN',
        12 => 'KLAIM ASURANSI',
        13 => 'KECELAKAAN KERJA',
        14 => 'SAKIT BERKEPANJANGAN',
        15 => 'ABSENSI DOKTER HONORER',
        21 => 'KATEGORI KHUSUS',
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $id => $nama) {
                Kategori::updateOrCreate(['id' => $id], ['nama' => $nama]);
            }
        });
    }
}
