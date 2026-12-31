<?php

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\Laporan\PeriodeLaporanRequest;
use App\Models\LaporanApproval;
use Illuminate\Support\Facades\Auth;

/**
 * Persetujuan laporan per unit dan periode. Route-nya dijaga middleware `admin`.
 *
 * Controller pemakai wajib mendefinisikan konstanta KATEGORI_ID.
 */
trait MenyetujuiLaporan
{
    public function approve(PeriodeLaporanRequest $request)
    {
        LaporanApproval::updateOrCreate(
            [...$request->validated(), 'kategori_id' => self::KATEGORI_ID],
            ['approved_by' => Auth::guard('admin')->id(), 'approved_at' => now()]
        );

        return back()->with('success', 'Data periode berhasil disetujui dan dikunci.');
    }

    public function unapprove(PeriodeLaporanRequest $request)
    {
        $dihapus = LaporanApproval::where([...$request->validated(), 'kategori_id' => self::KATEGORI_ID])->delete();

        return $dihapus
            ? back()->with('success', 'Persetujuan dibatalkan. Periode ini sekarang bisa diubah.')
            : back()->with('error', 'Data persetujuan tidak ditemukan.');
    }
}
