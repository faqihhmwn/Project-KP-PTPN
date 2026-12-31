<?php

namespace App\Http\Requests\Rekap;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Dasar validasi nominal per kategori untuk rekap Regional, BPJS, dan Kapitasi.
 */
abstract class RekapBiayaRequest extends FormRequest
{
    protected const NOMINAL = ['required', 'integer', 'min:0', 'max:999999999999999'];

    /** Nama isian sekaligus nama kolomnya di tabel. */
    abstract protected function kolomNilai(): string;

    /** @return class-string<Model> */
    abstract protected function modelKategori(): string;

    protected function prepareForValidation(): void
    {
        $nilai = $this->input($this->kolomNilai());

        $this->merge([
            // Saat ubah, periodenya ada di URL
            ...array_intersect_key($this->route()->parameters(), array_flip(['tahun', 'bulan_id'])),
            $this->kolomNilai() => is_array($nilai) ? array_map($this->tanpaTitikRibuan(...), $nilai) : $nilai,
        ]);
    }

    public function rules(): array
    {
        return [
            'bulan_id' => ['required', 'integer', 'exists:bulans,id'],
            'tahun' => ['required', 'integer', 'min:'.$this->tahunMinimal(), 'max:'.date('Y')],
            $this->kolomNilai() => ['required', 'array'],
            $this->kolomNilai().'.*' => self::NOMINAL,
        ];
    }

    /**
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $dikirim = array_keys($this->input($this->kolomNilai()));
            $seharusnya = $this->modelKategori()::pluck('id')->all();

            if (array_diff($dikirim, $seharusnya) || array_diff($seharusnya, $dikirim)) {
                $validator->errors()->add($this->kolomNilai(), 'Nominal harus diisi untuk semua kategori yang tersedia. Muat ulang halaman, lalu coba lagi.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['bulan_id' => 'bulan', $this->kolomNilai() => 'nominal', $this->kolomNilai().'.*' => 'nominal'];
    }

    /**
     * @return array<int, int> ID kategori => nominal
     */
    public function nilai(): array
    {
        return array_map(intval(...), $this->validated($this->kolomNilai()));
    }

    protected function tahunMinimal(): int
    {
        return 2000;
    }

    /**
     * "1.500.000" menjadi "1500000". Tanpa ini "1.500" terbaca sebagai angka 1,5.
     */
    protected function tanpaTitikRibuan(mixed $nilai): mixed
    {
        return is_string($nilai) && preg_match('/^\d{1,3}(\.\d{3})+$/', $nilai) ? str_replace('.', '', $nilai) : $nilai;
    }
}
