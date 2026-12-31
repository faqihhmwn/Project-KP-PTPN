<?php

namespace App\Http\Controllers\Laporan;

use App\Enums\JenisLaporan;
use App\Services\LaporanBulananService;
use Illuminate\Support\Facades\Gate;

class KependudukanController extends LaporanBulananController
{
    const JENIS = JenisLaporan::Kependudukan;

    /**
     * Hanya kependudukan yang bisa dihapus. Route-nya dijaga middleware `admin`.
     */
    public function destroy(LaporanBulananService $layanan, $id)
    {
        $laporan = $this->laporan()->findOrFail($id);
        Gate::authorize('delete', $laporan);
        $layanan->hapus($laporan);

        return back()->with('success', 'Data berhasil dihapus.');
    }
}
