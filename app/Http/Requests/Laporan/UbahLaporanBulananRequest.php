<?php

namespace App\Http\Requests\Laporan;

use App\Models\LaporanBulanan;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UbahLaporanBulananRequest extends FormRequest
{
    private ?LaporanBulanan $laporan = null;

    public function authorize(): Response
    {
        return Gate::inspect('update', $this->laporan());
    }

    public function rules(): array
    {
        return ['jumlah' => ['required', 'integer', 'min:0', 'max:2147483647']];
    }

    /**
     * Dicari di dalam kategori halaman ini, sehingga ID laporan jenis lain menghasilkan 404.
     */
    public function laporan(): LaporanBulanan
    {
        return $this->laporan ??= LaporanBulanan::where('kategori_id', $this->route()->getControllerClass()::KATEGORI_ID)
            ->findOrFail($this->route('id'));
    }
}
