<?php

namespace App\Http\Requests\Obat;

use App\Rules\NamaObatUnik;

class SimpanObatRequest extends ObatRequest
{
    public function rules(): array
    {
        return $this->aturanDasar() + [
            // Admin menambahkan ke semua unit sekaligus; unit yang sudah punya obat itu dilewati di controller
            'nama_obat' => ['required', 'string', 'max:255', ...($this->adalahAdmin() ? [] : [new NamaObatUnik($this->unitIdPengguna())])],
            'stok_awal' => ['required', 'integer', 'min:0', 'max:1000000'],
            'expired_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
