<?php

namespace App\Http\Requests\Rekap;

use App\Models\KategoriIuran;

class RekapBpjsRequest extends RekapBiayaRequest
{
    protected function kolomNilai(): string
    {
        return 'total_iuran_bpjs';
    }

    protected function modelKategori(): string
    {
        return KategoriIuran::class;
    }
}
