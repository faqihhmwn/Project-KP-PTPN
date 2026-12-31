<?php

namespace App\Http\Requests\Obat;

class SimpanPenerimaanObatRequest extends TransaksiObatRequest
{
    public function rules(): array
    {
        return [
            'obat_id' => ['required', 'integer'],
            'jumlah_masuk' => ['required', 'integer', 'min:1', 'max:1000000'],
            'tanggal_masuk' => $this->aturanTanggal(),
        ];
    }

    protected function obatIds(): array
    {
        return [$this->input('obat_id')];
    }
}
