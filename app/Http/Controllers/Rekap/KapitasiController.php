<?php

namespace App\Http\Controllers\Rekap;

use App\Exports\KapitasiExport;
use App\Http\Requests\Rekap\RekapKapitasiRequest;
use App\Models\Bulan;
use App\Models\DanaMasuk;
use App\Models\SisaSaldoKapitasi;
use App\Services\RekapBiayaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KapitasiController extends RekapBiayaController
{
    public function store(RekapKapitasiRequest $request)
    {
        $tahun = $request->integer('tahun');
        $bulanId = $request->integer('bulan_id');

        DB::transaction(function () use ($request, $tahun, $bulanId) {
            $this->rekap()->simpan($tahun, $bulanId, $request->nilai());
            $this->simpanDanaMasuk($request, $tahun, $bulanId);
        });

        return $this->kembali('Data berhasil disimpan.', $tahun, $bulanId);
    }

    public function update(RekapKapitasiRequest $request, int $tahun, int $bulan_id)
    {
        DB::transaction(function () use ($request, $tahun, $bulan_id) {
            $this->rekap()->ubah($tahun, $bulan_id, $request->nilai());
            $this->simpanDanaMasuk($request, $tahun, $bulan_id);
        });

        return $this->kembali('Data berhasil diperbarui.', $tahun, $bulan_id);
    }

    public function destroy(int $tahun, int $bulan_id)
    {
        return DB::transaction(function () use ($tahun, $bulan_id) {
            $respons = parent::destroy($tahun, $bulan_id);
            DanaMasuk::where('tahun', $tahun)->where('bulan_id', $bulan_id)->delete();

            return $respons;
        });
    }

    public function updateSaldoAwal(Request $request, int $tahun)
    {
        $request->merge(['saldo_awal_tahun' => str_replace('.', '', $request->saldo_awal_tahun)]);
        $request->validate(['saldo_awal_tahun' => 'required|integer|min:0|max:999999999999999']);

        SisaSaldoKapitasi::updateOrCreate(
            ['tahun' => $tahun],
            ['bulan_id' => null, 'saldo_awal_tahun' => $request->saldo_awal_tahun]
        );

        return $this->kembali('Saldo awal tahun berhasil diperbarui.', $tahun);
    }

    protected function rekap(): RekapBiayaService
    {
        return RekapBiayaService::kapitasi();
    }

    protected function nama(): string
    {
        return 'kapitasi';
    }

    protected function berkasExport(int $tahun): array
    {
        return [new KapitasiExport($tahun), 'biaya_pemakaian_kapitasi'];
    }

    protected function dataTambahan(?int $tahun): array
    {
        $saldo = $tahun ? $this->rekap()->saldoKapitasi($tahun) : ['awal' => 0, 'danaMasuk' => [], 'sisa' => []];
        $namaBulan = Bulan::pluck('nama', 'id');

        return [
            'saldoAwalTahun' => $saldo['awal'],
            'saldoSaatIni' => array_values(array_reverse($saldo['sisa']))[0] ?? 0,
            'danaMasuk' => $saldo['danaMasuk'],
            'sisaSaldoPerBulan' => collect($saldo['sisa'])
                ->map(fn ($sisa, $bulanId) => ['nama_bulan' => $namaBulan[$bulanId], 'sisa_saldo' => $sisa])
                ->all(),
        ];
    }

    private function simpanDanaMasuk(RekapKapitasiRequest $request, int $tahun, int $bulanId): void
    {
        DanaMasuk::updateOrCreate(
            ['tahun' => $tahun, 'bulan_id' => $bulanId],
            ['total_dana_masuk' => $request->integer('total_dana_masuk')]
        );
    }
}
