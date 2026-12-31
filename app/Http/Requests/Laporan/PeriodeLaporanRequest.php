<?php

namespace App\Http\Requests\Laporan;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Periode laporan satu unit yang akan disetujui atau dibatalkan persetujuannya.
 */
class PeriodeLaporanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
        ];
    }
}
