<?php

namespace App\Http\Requests\Rekap;

use App\Models\KategoriBiaya;

class BiayaTersediaRequest extends RekapBiayaRequest
{
    protected function kolomNilai(): string
    {
        return 'total_tersedia';
    }

    protected function modelKategori(): string
    {
        return KategoriBiaya::class;
    }

    public function rules(): array
    {
        // Biaya tersedia dicatat per tahun, bukan per bulan
        return array_diff_key(parent::rules(), ['bulan_id' => true]);
    }
}
