<?php

namespace App\Http\Controllers;

use App\Http\Requests\Obat\SimpanRekapitulasiObatRequest;
use App\Services\StokObatService;

class RekapitulasiObatController extends Controller
{
    public function storeOrUpdate(SimpanRekapitulasiObatRequest $request, StokObatService $stok)
    {
        $stok->catatPemakaian($request->validated('bulk'));

        return response()->json(['success' => true, 'message' => 'Data rekapitulasi berhasil disimpan.']);
    }
}
