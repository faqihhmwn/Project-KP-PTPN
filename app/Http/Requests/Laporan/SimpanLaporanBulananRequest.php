<?php

namespace App\Http\Requests\Laporan;

use App\Http\Controllers\Concerns\MembatasiAksesUnit;
use App\Models\SubKategori;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanLaporanBulananRequest extends FormRequest
{
    use MembatasiAksesUnit;

    public function rules(): array
    {
        return [
            // Akun unit selalu menyimpan untuk unitnya sendiri, apa pun yang dikirim
            'unit_id' => [Rule::excludeIf(! $this->adalahAdmin()), 'required', 'integer', 'exists:units,id'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:'.date('Y')],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    /**
     * Isian harus tepat mencakup semua subkategori milik laporan ini: subkategori kategori
     * lain ditolak, dan isian sebagian juga ditolak karena sisanya tidak bisa ditambahkan nanti.
     *
     * @return array<int, Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $dikirim = array_keys($this->input('jumlah'));
            $seharusnya = SubKategori::where('kategori_id', $this->kategoriId())->pluck('id')->all();

            if (array_diff($dikirim, $seharusnya)) {
                $validator->errors()->add('jumlah', 'Ada subkategori yang bukan bagian dari laporan ini.');
            } elseif (array_diff($seharusnya, $dikirim)) {
                $validator->errors()->add('jumlah', 'Jumlah untuk semua subkategori wajib diisi.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['jumlah.*' => 'jumlah'];
    }

    public function unitId(): int
    {
        return $this->adalahAdmin() ? (int) $this->validated('unit_id') : $this->unitIdPengguna();
    }

    private function kategoriId(): int
    {
        return $this->route()->getControllerClass()::KATEGORI_ID;
    }
}
