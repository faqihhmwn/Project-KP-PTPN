<?php

namespace App\Http\Requests\Obat;

use App\Models\Obat;
use App\Rules\NamaObatUnik;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UbahObatRequest extends ObatRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->obat());
    }

    public function rules(): array
    {
        $obat = $this->obat();

        // Tanggal baru tidak boleh lampau, tetapi obat yang sudah kedaluwarsa
        // tetap bisa diedit selama tanggalnya tidak diubah
        $tanggalTetap = $this->input('expired_date') === $obat->expired_date?->format('Y-m-d');

        return $this->aturanDasar() + [
            // Form admin menampilkan nama obat sebagai teks yang tidak bisa diubah
            'nama_obat' => $this->adalahAdmin()
                ? ['exclude']
                : ['required', 'string', 'max:255', new NamaObatUnik($obat->unit_id, $obat)],
            'expired_date' => ['nullable', 'date', ...($tanggalTetap ? [] : ['after_or_equal:today'])],
        ];
    }

    private function obat(): Obat
    {
        return $this->route('obat');
    }
}
