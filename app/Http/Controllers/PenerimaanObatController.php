<?php

namespace App\Http\Controllers;

use App\Http\Requests\Obat\SimpanPenerimaanObatRequest;
use App\Services\StokObatService;

class PenerimaanObatController extends Controller
{
    public function store(SimpanPenerimaanObatRequest $request, StokObatService $stok)
    {
        $penerimaan = $stok->catatPenerimaan(
            $request->integer('obat_id'),
            $request->validated('tanggal_masuk'),
            $request->integer('jumlah_masuk')
        );

        return response()->json([
            'success' => true,
            'message' => "Penerimaan obat berhasil disimpan. Total masuk di tanggal ini: {$penerimaan->jumlah_masuk}.",
        ]);
    }
}
