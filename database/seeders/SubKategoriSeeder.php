<?php

namespace Database\Seeders;

use App\Models\SubKategori;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Subkategori laporan. ID 82-85 dipakai langsung oleh Kategori Khusus dan export-nya.
 *
 * Ejaan mengikuti data produksi, termasuk "CEROSIS HEPATIS".
 */
class SubKategoriSeeder extends Seeder
{
    /** kategori_id => [id => nama] */
    private const DATA = [
        // KEPENDUDUKAN
        1 => [
            1 => 'PEKERJA',
            2 => 'BATIH',
            3 => 'PENSIUNAN',
            4 => 'ISTRI',
            5 => 'HONORER',
            6 => 'OS',
            7 => 'ILA',
            8 => 'LAIN-LAIN',
        ],
        // PENYAKIT
        2 => [
            9 => 'Peny. Saluran Pernafasan',
            10 => 'Peny. Saluran Pencernaan',
            11 => 'Peny. Jantung dan Pembuluh Darah',
            12 => 'Peny. Saluran Kemih dan Kelamin',
            13 => 'Peny. Kulit',
            14 => 'Peny. Syaraf dan Jiwa',
            15 => 'Peny. Mata',
            16 => 'Peny. Telinga dan Mastoid',
            17 => 'Peny. Otot dan Tulang',
            18 => 'Peny. Darah dan Gizi',
            19 => 'Peny. Mulut dan Gigi',
            20 => 'Peny. Kandungan',
            21 => 'Peny. Degeneratif',
            22 => 'Peny. Epidemi',
            23 => 'Peny. Fisis dan Kimia',
            24 => 'Peny. Lain-lain',
        ],
        // OPNAME
        3 => [
            25 => 'Pekerja',
            26 => 'Batih Pekerja',
            27 => 'Pensiunan',
            28 => 'Batih Pensiunan',
        ],
        // PENYAKIT KRONIS
        4 => [
            29 => 'TBC',
            30 => 'DM',
            31 => 'HIPERTENSI',
            32 => 'ASMA BRONCHIALE',
            33 => 'CRF',
            34 => 'KANKER/KARSINOMA',
            35 => 'CEROSIS HEPATIS',
            36 => 'DEPRESI',
            37 => 'STROKE',
            38 => 'DC',
        ],
        // KONSULTASI KLINIK
        5 => [
            39 => 'Kasus Baru',
            40 => 'Kasus Lama',
        ],
        // CUTI SAKIT
        6 => [
            41 => 'Cuti Sakit',
            42 => 'Hari Sakit',
        ],
        // PESERTA KB
        7 => [
            43 => 'PIL',
            44 => 'IUD',
            45 => 'INJEKSI',
            46 => 'IMPLANT',
            47 => 'MOW',
            48 => 'MOP',
            49 => 'KONDOM',
        ],
        // METODE KB
        8 => [
            50 => 'PUS',
            51 => 'AKSEPTOR',
            52 => 'SISA PUS',
            53 => 'PUS (%)',
            54 => 'MANTAP',
            55 => 'TAK MANTAP',
        ],
        // KEHAMILAN
        9 => [
            56 => 'Lama (Bulan lalu)',
            57 => 'Baru (Bulan ini)',
            58 => 'Partus',
        ],
        // IMUNISASI
        10 => [
            59 => 'BCG',
            60 => 'POLIO 1',
            61 => 'PENTABIO 1, POLIO 2',
            62 => 'PENTABIO 2, POLIO 3',
            63 => 'PENTABIO 3, POLIO 4',
            64 => 'CAMPAK',
            65 => 'BOOSTER PENTA',
            66 => 'BOOSTER CAMPAK',
            67 => 'VAKSIN MR/VIT A/POLIO',
        ],
        // KEMATIAN
        11 => [
            68 => 'PEKERJA',
            69 => 'BATIH',
            70 => 'PENSIUNAN',
            71 => 'BATIH PENSIUNAN',
        ],
        // KLAIM ASURANSI
        12 => [
            72 => 'Dalam proses',
            73 => 'Sudah Selesai',
        ],
        // KECELAKAAN KERJA
        13 => [
            74 => 'Fatal/Meninggal',
            75 => 'Berat/Cacat Total',
            76 => 'Sedang/cacat sebagian',
            77 => 'Ringan',
        ],
        // SAKIT BERKEPANJANGAN
        14 => [
            78 => 'KASUS BARU',
            79 => 'KASUS LAMA',
        ],
        // ABSENSI DOKTER HONORER
        15 => [
            80 => 'HADIR',
            81 => 'TIDAK HADIR',
        ],
        // KATEGORI KHUSUS
        21 => [
            82 => 'PEKERJA DISABILITAS',
            83 => 'CUTI HAMIL',
            84 => 'CUTI MELAHIRKAN',
            85 => 'CUTI KARYAWAN KARENA ISTRI MELAHIRKAN',
        ],
    ];

    public function run(): void
    {
        // `id` tidak fillable; tanpa unguarded nilainya diabaikan dan ID bergeser
        Model::unguarded(function () {
            foreach (self::DATA as $kategoriId => $subkategori) {
                foreach ($subkategori as $id => $nama) {
                    SubKategori::updateOrCreate(['id' => $id], ['kategori_id' => $kategoriId, 'nama' => $nama]);
                }
            }
        });
    }
}
