<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RekapitulasiValidasiGlobal;
use App\Services\KunciPeriode;
use Illuminate\Http\Request;

/**
 * Validasi (penguncian) bulan. Input hariannya memakai RekapitulasiObatController yang sama dengan unit.
 */
class AdminRekapitulasiObatController extends Controller
{
    /**
     * Kunci data obat semua unit untuk satu bulan.
     */
    public function validasiGlobal(Request $request, KunciPeriode $kunci)
    {
        $periode = $this->periode($request);

        RekapitulasiValidasiGlobal::updateOrCreate($periode, ['validated_at' => now(), 'validated_by' => auth('admin')->id()]);

        return back()->with('success', 'Data obat '.$kunci->namaPeriode(...$periode).' berhasil divalidasi.');
    }

    public function batalkanValidasiGlobal(Request $request, KunciPeriode $kunci)
    {
        $periode = $this->periode($request);

        RekapitulasiValidasiGlobal::where($periode)->delete();

        return back()->with('success', 'Validasi data obat '.$kunci->namaPeriode(...$periode).' telah dibatalkan.');
    }

    /**
     * @return array{bulan: int, tahun: int}
     */
    private function periode(Request $request): array
    {
        $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|between:2000,2100',
        ]);

        return ['bulan' => $request->integer('bulan'), 'tahun' => $request->integer('tahun')];
    }
}
