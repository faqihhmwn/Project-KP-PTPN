<?php

namespace App\Http\Requests\Rekap;

use App\Models\KategoriKapitasi;

class RekapKapitasiRequest extends RekapBiayaRequest
{
    protected function kolomNilai(): string
    {
        return 'total_biaya_kapitasi';
    }

    protected function modelKategori(): string
    {
        return KategoriKapitasi::class;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['total_dana_masuk' => $this->tanpaTitikRibuan($this->input('total_dana_masuk'))]);
    }

    public function rules(): array
    {
        return parent::rules() + ['total_dana_masuk' => self::NOMINAL];
    }

    protected function tahunMinimal(): int
    {
        return 2025;
    }
}
