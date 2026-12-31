<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;

class AbsensiDokterHonorerController extends LaporanBulananController
{
    const JENIS = JenisLaporan::AbsensiDokterHonorer;

    // Nama berkas unduhan sejak awal memakai "honor", tidak mengikuti slug
    protected function namaBerkas(): string
    {
        return 'absensi_dokter_honor';
    }
}
