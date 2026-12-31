<?php

namespace App\Http\Requests\Obat;

use App\Http\Controllers\Concerns\MembatasiAksesUnit;
use Illuminate\Foundation\Http\FormRequest;

abstract class ObatRequest extends FormRequest
{
    use MembatasiAksesUnit;

    /** Batas atas mencegah hasil kali harga dan jumlah melewati kapasitas kolom total_biaya. */
    protected const HARGA_MAKSIMAL = 50_000_000;

    protected function prepareForValidation(): void
    {
        // Nama obat disimpan dalam huruf kapital agar penulisannya seragam
        if (is_string($this->input('nama_obat'))) {
            $this->merge(['nama_obat' => mb_strtoupper(trim($this->input('nama_obat')))]);
        }
    }

    protected function aturanDasar(): array
    {
        return [
            'jenis_obat' => ['nullable', 'string', 'max:255'],
            'harga_satuan' => ['required', 'numeric', 'min:0', 'max:'.self::HARGA_MAKSIMAL],
            'satuan' => ['required', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return ['expired_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh sebelum hari ini.'];
    }
}
