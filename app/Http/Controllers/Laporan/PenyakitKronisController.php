<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;

class PenyakitKronisController extends LaporanBulananController
{
    const JENIS = JenisLaporan::PenyakitKronis;
}
