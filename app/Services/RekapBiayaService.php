<?php

namespace App\Services;

use App\Exceptions\OperasiDitolakException;
use App\Exceptions\PeriodeTerkunciException;
use App\Models\RekapBiayaKesehatan;
use App\Models\RekapBpjsIuran;
use App\Models\RekapDanaKapitasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Penyimpanan rekap bulanan Regional, BPJS, dan Kapitasi.
 *
 * Setiap bulan terdiri atas satu baris per kategori dan satu baris total (kategori NULL).
 * Status validasi disimpan di baris total; bulan yang sudah divalidasi tidak bisa diubah.
 */
class RekapBiayaService
{
    /**
     * @param  class-string<Model>  $model
     */
    private function __construct(private string $model, private string $kolomKategori, private string $kolomNilai) {}

    public static function regional(): self
    {
        return new self(RekapBiayaKesehatan::class, 'kategori_biaya_id', 'total_biaya_kesehatan');
    }

    public static function bpjs(): self
    {
        return new self(RekapBpjsIuran::class, 'kategori_iuran_id', 'total_iuran_bpjs');
    }

    public static function kapitasi(): self
    {
        return new self(RekapDanaKapitasi::class, 'kategori_kapitasi_id', 'total_biaya_kapitasi');
    }

    /**
     * @param  array<int, int>  $nilai  ID kategori => nominal
     */
    public function simpan(int $tahun, int $bulanId, array $nilai): void
    {
        DB::transaction(function () use ($tahun, $bulanId, $nilai) {
            $this->pastikanBelumDivalidasi($tahun, $bulanId);

            $terisi = $this->periode($tahun, $bulanId)->pluck($this->kolomKategori)->all();

            if (! array_diff([null, ...array_keys($nilai)], $terisi)) {
                throw new OperasiDitolakException('Data bulan ini sudah pernah disimpan. Gunakan tombol "Edit" untuk mengubahnya.');
            }

            // Sisa penyimpanan yang tidak lengkap diganti seluruhnya
            $this->periode($tahun, $bulanId)->delete();
            $this->tulis($tahun, $bulanId, $nilai);
        }, 3);
    }

    /**
     * @param  array<int, int>  $nilai  ID kategori => nominal
     */
    public function ubah(int $tahun, int $bulanId, array $nilai): void
    {
        DB::transaction(function () use ($tahun, $bulanId, $nilai) {
            $this->pastikanBelumDivalidasi($tahun, $bulanId);
            $this->tulis($tahun, $bulanId, $nilai);
        }, 3);
    }

    public function hapus(int $tahun, int $bulanId): void
    {
        DB::transaction(function () use ($tahun, $bulanId) {
            $this->pastikanBelumDivalidasi($tahun, $bulanId);
            $this->periode($tahun, $bulanId)->delete();
        }, 3);
    }

    public function validasi(int $tahun, int $bulanId): void
    {
        $total = $this->periode($tahun, $bulanId)->whereNull($this->kolomKategori)->firstOrFail();
        $total->validasi = true;
        $total->save();
    }

    private function pastikanBelumDivalidasi(int $tahun, int $bulanId): void
    {
        $total = $this->periode($tahun, $bulanId)->whereNull($this->kolomKategori)->lockForUpdate()->first();

        if ($total?->validasi) {
            throw new PeriodeTerkunciException('Data bulan ini sudah divalidasi, sehingga tidak bisa diubah atau dihapus.');
        }
    }

    private function tulis(int $tahun, int $bulanId, array $nilai): void
    {
        foreach ($nilai as $kategoriId => $nominal) {
            $this->tulisBaris($tahun, $bulanId, $kategoriId, $nominal);
        }

        $this->tulisBaris($tahun, $bulanId, null, array_sum($nilai));
    }

    private function tulisBaris(int $tahun, int $bulanId, ?int $kategoriId, int $nominal): void
    {
        $this->model::updateOrCreate(
            ['tahun' => $tahun, 'bulan_id' => $bulanId, $this->kolomKategori => $kategoriId],
            [$this->kolomNilai => $nominal]
        );
    }

    private function periode(int $tahun, int $bulanId): Builder
    {
        return $this->model::where('tahun', $tahun)->where('bulan_id', $bulanId);
    }
}
