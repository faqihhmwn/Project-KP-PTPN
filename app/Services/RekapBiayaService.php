<?php

namespace App\Services;

use App\Exceptions\OperasiDitolakException;
use App\Exceptions\PeriodeTerkunciException;
use App\Models\Bulan;
use App\Models\DanaMasuk;
use App\Models\KategoriBiaya;
use App\Models\KategoriIuran;
use App\Models\KategoriKapitasi;
use App\Models\RekapBiayaKesehatan;
use App\Models\RekapBpjsIuran;
use App\Models\RekapDanaKapitasi;
use App\Models\SisaSaldoKapitasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
     * @param  class-string<Model>  $modelKategori
     */
    private function __construct(
        private string $model,
        private string $kolomKategori,
        private string $kolomNilai,
        private string $modelKategori,
    ) {}

    public static function regional(): self
    {
        return new self(RekapBiayaKesehatan::class, 'kategori_biaya_id', 'total_biaya_kesehatan', KategoriBiaya::class);
    }

    public static function bpjs(): self
    {
        return new self(RekapBpjsIuran::class, 'kategori_iuran_id', 'total_iuran_bpjs', KategoriIuran::class);
    }

    public static function kapitasi(): self
    {
        return new self(RekapDanaKapitasi::class, 'kategori_kapitasi_id', 'total_biaya_kapitasi', KategoriKapitasi::class);
    }

    public function kategori(): Collection
    {
        return $this->modelKategori::orderBy('id')->get();
    }

    /**
     * Nominal satu tahun per bulan, diambil dengan satu query.
     *
     * Baris tanpa kategori di database adalah total bulan itu, dan status validasi hanya
     * disimpan di sana. Hanya bulan yang sudah diisi yang muncul.
     *
     * @return array<int, array{kategori: array<int, int>, total: int, validasi: bool}> ID bulan => isi
     */
    public function perBulan(int $tahun): array
    {
        return $this->model::where('tahun', $tahun)
            ->whereNotNull('bulan_id')
            ->orderBy('bulan_id')
            ->get()
            ->groupBy('bulan_id')
            ->map(function ($baris) {
                [$total, $rincian] = $baris->partition(fn ($satu) => $satu->{$this->kolomKategori} === null);

                return [
                    'kategori' => $rincian->pluck($this->kolomNilai, $this->kolomKategori)->map(intval(...))->all(),
                    'total' => (int) $total->first()?->{$this->kolomNilai},
                    'validasi' => (bool) $total->first()?->validasi,
                ];
            })
            ->all();
    }

    /**
     * Isi tabel di halaman rekap: `grouped` per bulan dan `annualTotals` setahun.
     */
    public function ringkasan(?int $tahun): array
    {
        $perBulan = $tahun ? $this->perBulan($tahun) : [];
        $namaBulan = Bulan::pluck('nama', 'id');

        $totalSetahun = ['all_kategoris_total' => array_sum(array_column($perBulan, 'total'))];
        foreach ($this->kategori() as $kategori) {
            $totalSetahun[$kategori->id] = array_sum(array_column(array_column($perBulan, 'kategori'), $kategori->id));
        }

        return [
            'grouped' => array_map(
                fn ($bulanId, $isi) => ['bulan_id' => $bulanId, 'bulan' => $namaBulan[$bulanId], 'tahun' => $tahun, ...$isi],
                array_keys($perBulan),
                $perBulan
            ),
            'annualTotals' => $totalSetahun,
        ];
    }

    /**
     * Saldo dana kapitasi berjalan: saldo bulan lalu + dana masuk - total pembayaran.
     *
     * @return array{awal: int, danaMasuk: array<int, int>, sisa: array<int, int>} dana dan sisa per ID bulan
     */
    public function saldoKapitasi(int $tahun): array
    {
        $awal = (int) SisaSaldoKapitasi::where('tahun', $tahun)->value('saldo_awal_tahun');
        $danaMasuk = DanaMasuk::where('tahun', $tahun)->pluck('total_dana_masuk', 'bulan_id')->map(intval(...))->all();
        $pembayaran = self::kapitasi()->perBulan($tahun);
        $saldo = $awal;
        $sisa = [];

        foreach (Bulan::orderBy('id')->pluck('id') as $bulanId) {
            $saldo += ($danaMasuk[$bulanId] ?? 0) - ($pembayaran[$bulanId]['total'] ?? 0);
            $sisa[$bulanId] = $saldo;
        }

        return ['awal' => $awal, 'danaMasuk' => $danaMasuk, 'sisa' => $sisa];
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
