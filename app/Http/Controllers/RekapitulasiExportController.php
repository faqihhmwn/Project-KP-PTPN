<?php

namespace App\Http\Controllers;

use App\Exports\ObatExport;
use App\Models\Unit;
use App\Support\NamaBulan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Unduhan rekapitulasi obat. Unit mengunduh datanya sendiri; admin memilih unitnya.
 */
class RekapitulasiExportController extends Controller
{
    public function export(Request $request)
    {
        // Di luar try agar pesan validasi tetap sampai ke pengguna
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            ...($this->adalahAdmin() ? ['unit_id' => ['required', 'integer', 'exists:units,id']] : []),
        ]);

        $unitId = $this->adalahAdmin() ? $request->integer('unit_id') : $this->unitIdPengguna();
        $mulai = Carbon::parse($request->input('start_date'));
        $selesai = Carbon::parse($request->input('end_date'));

        if ($mulai->diffInMonths($selesai) > 3) {
            return back()->with('error', 'Range tanggal maksimal 3 bulan.');
        }

        $berkas = 'rekapitulasi-obat-'.NamaBulan::dari($mulai->month).'-'.$mulai->year;

        if ($this->adalahAdmin()) {
            $berkas .= '-unit-'.Str::upper(Str::slug(Unit::find($unitId)->nama));
        }

        try {
            return Excel::download(new ObatExport($mulai, $selesai, $unitId), "$berkas.xlsx");
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengekspor data. Silakan coba lagi.');
        }
    }
}
