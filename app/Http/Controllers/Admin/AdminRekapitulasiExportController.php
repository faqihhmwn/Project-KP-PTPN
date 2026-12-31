<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Exports\ObatExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Unit;

class AdminRekapitulasiExportController extends Controller
{
    /**
     * Unduh rekapitulasi obat milik unit yang dipilih admin.
     */
    public function export(Request $request)
    {
        // Di luar try agar pesan validasi tetap sampai ke pengguna
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'unit_id' => 'required|integer|exists:units,id',
        ]);

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);
        $unit = Unit::findOrFail($request->unit_id);

        // Batasi rentang tanggal maksimal 3 bulan
        if ($startDate->diffInMonths($endDate) > 3) {
            return back()->with('error', 'Range tanggal maksimal 3 bulan.');
        }

        $filename = 'rekapitulasi-obat-'.$startDate->format('F-Y').'-unit-'.Str::upper(Str::slug($unit->nama)).'.xlsx';

        try {
            return Excel::download(new ObatExport($startDate, $endDate, $unit->id), $filename);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengekspor data. Silakan coba lagi.');
        }
    }
}
