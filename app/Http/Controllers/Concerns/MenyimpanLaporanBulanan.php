<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\Laporan\SimpanLaporanBulananRequest;
use App\Http\Requests\Laporan\UbahLaporanBulananRequest;
use App\Services\LaporanBulananService;
use Illuminate\Support\Facades\Auth;

/**
 * Simpan, ubah, dan setujui laporan; sama untuk semua jenis laporan bulanan.
 *
 * Controller pemakai wajib mendefinisikan konstanta KATEGORI_ID.
 */
trait MenyimpanLaporanBulanan
{
    use MenyetujuiLaporan;

    public function store(SimpanLaporanBulananRequest $request, LaporanBulananService $layanan)
    {
        $layanan->simpan(
            self::KATEGORI_ID,
            $request->unitId(),
            $request->integer('bulan'),
            $request->integer('tahun'),
            $request->validated('jumlah'),
            Auth::guard('web')->id()
        );

        return back()->with('success', 'Laporan berhasil disimpan.');
    }

    public function update(UbahLaporanBulananRequest $request, LaporanBulananService $layanan)
    {
        $layanan->ubah($request->laporan(), $request->integer('jumlah'));

        return back()->with('success', 'Laporan berhasil diperbarui.');
    }
}
