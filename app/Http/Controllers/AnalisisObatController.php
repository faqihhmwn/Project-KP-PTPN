<?php

namespace App\Http\Controllers;

use App\Exports\AnalisisObatExport;
use App\Models\RekapitulasiObat;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Dipakai route unit dan admin: unit hanya melihat datanya sendiri, admin melihat semua unit.
 */
class AnalisisObatController extends Controller
{
    public function index(Request $request)
    {
        return view('obat.analisis-obat', [
            'data' => RekapitulasiObat::analisis($this->saring($request), $this->batasUnit())->get(),
        ]);
    }

    public function export(Request $request)
    {
        return Excel::download(new AnalisisObatExport($this->saring($request), $this->batasUnit()), 'analisis-obat.xlsx');
    }

    private function saring(Request $request): array
    {
        return $request->validate([
            'obat' => ['nullable', 'string'],
            'jenis' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);
    }

    private function batasUnit(): ?int
    {
        return $this->adalahAdmin() ? null : $this->unitIdPengguna();
    }
}
