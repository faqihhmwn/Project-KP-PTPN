<?php

namespace App\Http\Controllers;

use App\Exports\ObatExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class RekapitulasiExportController extends Controller
{
    /**
     * Unduh rekapitulasi obat milik unit pengguna yang login.
     */
    public function export(Request $request)
    {
        // Di luar try agar pesan validasi tetap sampai ke pengguna
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $unitId = $this->unitIdPengguna();
        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        // Batasi rentang tanggal maksimal 3 bulan
        if ($startDate->diffInMonths($endDate) > 3) {
            return back()->with('error', 'Range tanggal maksimal 3 bulan');
        }

        $filename = 'rekapitulasi-obat-' . $startDate->format('F-Y') . '.xlsx';

        try {
            return Excel::download(new ObatExport($startDate, $endDate, $unitId), $filename);
        } catch (\Throwable $e) {
            Log::error('Export rekapitulasi obat gagal', ['exception' => $e]);

            return back()->with('error', 'Gagal mengekspor data. Silakan coba lagi.');
        }
    }
}
