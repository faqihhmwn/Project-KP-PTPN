<?php

namespace App\Http\Controllers\Rekap;

use App\Exports\BpjsExport;
use App\Http\Requests\Rekap\RekapBpjsRequest;
use App\Services\RekapBiayaService;

class BpjsController extends RekapBiayaController
{
    public function store(RekapBpjsRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulanId = $request->integer('bulan_id');
        $this->rekap()->simpan($tahun, $bulanId, $request->nilai());

        return $this->kembali('Data berhasil disimpan.', $tahun, $bulanId);
    }

    public function update(RekapBpjsRequest $request, int $tahun, int $bulan_id)
    {
        $this->rekap()->ubah($tahun, $bulan_id, $request->nilai());

        return $this->kembali('Data berhasil diperbarui.', $tahun, $bulan_id);
    }

    protected function rekap(): RekapBiayaService
    {
        return RekapBiayaService::bpjs();
    }

    protected function nama(): string
    {
        return 'bpjs';
    }

    protected function berkasExport(int $tahun): array
    {
        return [new BpjsExport($tahun), 'rekap_iuran_bpjs'];
    }
}
