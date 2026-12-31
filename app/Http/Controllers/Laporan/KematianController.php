<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;

class KematianController extends LaporanBulananController
{
    const JENIS = JenisLaporan::Kematian;
}
