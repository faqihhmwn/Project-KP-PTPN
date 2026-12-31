<?php

namespace App\Http\Requests\Obat;

/**
 * Pemakaian harian, dikirim sekaligus lewat `bulk` atau satu per satu (simpan otomatis).
 *
 * Hanya obat, tanggal, dan jumlah yang dibaca. Stok, sisa, dan biaya dari browser diabaikan.
 */
class SimpanRekapitulasiObatRequest extends TransaksiObatRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('bulk')) {
            $this->merge(['bulk' => [$this->only('obat_id', 'tanggal', 'jumlah_keluar')]]);
        }
    }

    public function rules(): array
    {
        return [
            'bulk' => ['required', 'array', 'max:20000'],
            'bulk.*.obat_id' => ['required', 'integer'],
            'bulk.*.tanggal' => $this->aturanTanggal(),
            'bulk.*.jumlah_keluar' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'bulk' => 'data pemakaian',
            'bulk.*.obat_id' => 'obat',
            'bulk.*.tanggal' => 'tanggal',
            'bulk.*.jumlah_keluar' => 'jumlah pemakaian',
        ];
    }

    protected function obatIds(): array
    {
        return is_array($this->input('bulk')) ? array_column($this->input('bulk'), 'obat_id') : [];
    }
}
