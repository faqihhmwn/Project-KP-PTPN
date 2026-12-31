<?php

namespace App\Http\Controllers\Rekap;

use App\Exports\RekapBiayaKesehatanExport;
use App\Http\Requests\Rekap\BiayaTersediaRequest;
use App\Http\Requests\Rekap\RekapRegionalRequest;
use App\Models\BiayaTersedia;
use App\Services\RekapBiayaService;
use Illuminate\Support\Facades\DB;

class RegionalController extends RekapBiayaController
{
    public function store(RekapRegionalRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulanId = $request->integer('bulan_id');
        $this->rekap()->simpan($tahun, $bulanId, $request->nilai());

        return $this->kembali('Data berhasil disimpan.', $tahun, $bulanId);
    }

    public function update(RekapRegionalRequest $request, int $tahun, int $bulan_id)
    {
        $this->rekap()->ubah($tahun, $bulan_id, $request->nilai());

        return $this->kembali('Data berhasil diperbarui.', $tahun, $bulan_id);
    }

    /**
     * Simpan anggaran (biaya tersedia) satu tahun untuk semua kategori.
     */
    public function storeOrUpdateBiayaTersedia(BiayaTersediaRequest $request)
    {
        $tahun = $request->integer('tahun');
        $nilai = $request->nilai();

        DB::transaction(function () use ($tahun, $nilai) {
            foreach ($nilai as $kategoriId => $nominal) {
                BiayaTersedia::updateOrCreate(['tahun' => $tahun, 'kategori_biaya_id' => $kategoriId], ['total_tersedia' => $nominal]);
            }

            // Baris tanpa kategori menyimpan totalnya
            BiayaTersedia::updateOrCreate(['tahun' => $tahun, 'kategori_biaya_id' => null], ['total_tersedia' => array_sum($nilai)]);
        });

        return $this->kembali('Data biaya tersedia berhasil diperbarui.', $tahun);
    }

    public function destroyBiayaTersedia(int $tahun)
    {
        BiayaTersedia::where('tahun', $tahun)->delete();

        return $this->kembali('Data biaya tersedia berhasil dihapus.', $tahun);
    }

    protected function rekap(): RekapBiayaService
    {
        return RekapBiayaService::regional();
    }

    protected function nama(): string
    {
        return 'regional';
    }

    protected function berkasExport(int $tahun): array
    {
        return [new RekapBiayaKesehatanExport($tahun), 'rekap_biaya_kesehatan'];
    }

    protected function dataTambahan(?int $tahun): array
    {
        $tersedia = $tahun ? BiayaTersedia::where('tahun', $tahun)->get() : collect();

        return ['biayaTersedia' => $tersedia->mapWithKeys(
            fn ($baris) => [$baris->kategori_biaya_id ?? 'all_kategoris_total' => $baris->total_tersedia]
        )->all()];
    }
}
