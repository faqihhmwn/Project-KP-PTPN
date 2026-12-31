<?php

namespace App\Http\Requests\Rekap;

use App\Models\KategoriBiaya;

class RekapRegionalRequest extends RekapBiayaRequest
{
    protected function kolomNilai(): string
    {
        return 'total_biaya_kesehatan';
    }

    protected function modelKategori(): string
    {
        return KategoriBiaya::class;
    }
}
