<?php

namespace App\Http\Requests\Laporan;

use App\Http\Controllers\Concerns\MembatasiAksesUnit;
use App\Http\Controllers\Laporan\KategoriKhususController;
use App\Models\InputManual;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk tambah dan ubah; saat ubah, route membawa ID datanya.
 */
class KategoriKhususRequest extends FormRequest
{
    use MembatasiAksesUnit;

    /** Hanya subkategori ini yang punya jenis disabilitas. */
    private const PEKERJA_DISABILITAS = 82;

    private ?InputManual $dataKhusus = null;

    public function authorize(): Response
    {
        return $this->route('id') ? Gate::inspect('update', $this->dataKhusus()) : Response::allow();
    }

    public function rules(): array
    {
        return [
            'unit_id' => [Rule::excludeIf(! $this->adalahAdmin()), 'required', 'integer', 'exists:units,id'],
            'subkategori_id' => ['required', 'integer', Rule::exists('subkategori', 'id')->where('kategori_id', KategoriKhususController::KATEGORI_ID)],
            'nama' => ['required', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:100'],
            'jenis_disabilitas' => [Rule::requiredIf($this->pekerjaDisabilitas()), 'nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:'.date('Y')],
        ];
    }

    public function messages(): array
    {
        return ['subkategori_id.exists' => 'Subkategori yang dipilih bukan bagian dari Kategori Khusus.'];
    }

    public function dataKhusus(): InputManual
    {
        return $this->dataKhusus ??= InputManual::findOrFail($this->route('id'));
    }

    /**
     * Isian siap simpan. Akun unit tidak bisa memindahkan data ke unit lain.
     */
    public function isian(): array
    {
        return [
            ...$this->validated(),
            'unit_id' => $this->adalahAdmin() ? (int) $this->validated('unit_id') : $this->unitIdPengguna(),
            'jenis_disabilitas' => $this->pekerjaDisabilitas() ? $this->validated('jenis_disabilitas') : null,
        ];
    }

    private function pekerjaDisabilitas(): bool
    {
        return $this->integer('subkategori_id') === self::PEKERJA_DISABILITAS;
    }
}
