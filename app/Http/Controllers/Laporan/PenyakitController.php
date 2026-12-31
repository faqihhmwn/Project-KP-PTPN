<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;

class PenyakitController extends LaporanBulananController
{
    const JENIS = JenisLaporan::Penyakit;
}
