<?php

namespace App\Services;

use App\Exceptions\OperasiDitolakException;
use App\Models\InputManual;
use App\Models\LaporanBulanan;
use Illuminate\Support\Facades\DB;

/**
 * Menyimpan laporan sambil memastikan periodenya belum disetujui.
 */
class LaporanBulananService
{
    public function __construct(private KunciPeriode $kunci) {}

    /**
     * @param  array<int, int|string>  $jumlah  ID subkategori => jumlah
     */
    public function simpan(int $kategoriId, int $unitId, int $bulan, int $tahun, array $jumlah, ?int $userId): void
    {
        DB::transaction(function () use ($kategoriId, $unitId, $bulan, $tahun, $jumlah, $userId) {
            $this->kunci->pastikanLaporanTerbuka($unitId, $kategoriId, $bulan, $tahun);

            $periode = ['unit_id' => $unitId, 'kategori_id' => $kategoriId, 'bulan' => $bulan, 'tahun' => $tahun];

            if (LaporanBulanan::where($periode)->exists()) {
                throw new OperasiDitolakException('Data untuk periode ini sudah ada. Gunakan tombol "Edit" untuk mengubahnya.');
            }

            foreach ($jumlah as $subkategoriId => $nilai) {
                LaporanBulanan::create([...$periode, 'subkategori_id' => $subkategoriId, 'user_id' => $userId, 'jumlah' => $nilai]);
            }
        }, 3);
    }

    public function ubah(LaporanBulanan $laporan, int $jumlah): void
    {
        DB::transaction(function () use ($laporan, $jumlah) {
            $this->pastikanTerbuka($laporan, $laporan->kategori_id);
            $laporan->update(['jumlah' => $jumlah]);
        }, 3);
    }

    public function hapus(LaporanBulanan $laporan): void
    {
        DB::transaction(function () use ($laporan) {
            $this->pastikanTerbuka($laporan, $laporan->kategori_id);
            $laporan->delete();
        }, 3);
    }

    /**
     * Tambah atau ubah data Kategori Khusus. Saat dipindah periode atau unit,
     * periode asal dan tujuan sama-sama harus belum disetujui.
     */
    public function simpanKategoriKhusus(InputManual $data, int $kategoriId, array $isian): void
    {
        DB::transaction(function () use ($data, $kategoriId, $isian) {
            if ($data->exists) {
                $this->pastikanTerbuka($data, $kategoriId);
            }

            $data->fill($isian);
            $this->pastikanTerbuka($data, $kategoriId);
            $data->save();
        }, 3);
    }

    public function hapusKategoriKhusus(InputManual $data, int $kategoriId): void
    {
        DB::transaction(function () use ($data, $kategoriId) {
            $this->pastikanTerbuka($data, $kategoriId);
            $data->delete();
        }, 3);
    }

    private function pastikanTerbuka(LaporanBulanan|InputManual $data, int $kategoriId): void
    {
        $this->kunci->pastikanLaporanTerbuka((int) $data->unit_id, $kategoriId, (int) $data->bulan, (int) $data->tahun);
    }
}
