<?php

namespace App\Services;

use App\Exceptions\PeriodeTerkunciException;
use App\Models\LaporanApproval;
use App\Models\RekapitulasiValidasiGlobal;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu-satunya penentu apakah sebuah periode masih boleh diubah.
 *
 * - Stok obat dikunci per bulan untuk semua unit lewat `rekapitulasi_validasi_global`.
 * - Laporan dikunci per unit, kategori, dan bulan lewat `laporan_approvals`.
 *
 * Kunci berlaku juga untuk admin: validasi harus dibatalkan dulu sebelum data diubah.
 * Panggil method `pastikan...` di dalam transaksi. `sharedLock` membuat admin yang
 * memvalidasi bersamaan menunggu sampai penyimpanan selesai.
 */
class KunciPeriode
{
    public function obatTerkunci(int $bulan, int $tahun): bool
    {
        return RekapitulasiValidasiGlobal::where('bulan', $bulan)->where('tahun', $tahun)->sharedLock()->exists();
    }

    public function pastikanObatTerbuka(int $bulan, int $tahun): void
    {
        if ($this->obatTerkunci($bulan, $tahun)) {
            throw new PeriodeTerkunciException(
                'Data obat '.$this->namaPeriode($bulan, $tahun).' sudah divalidasi. Batalkan validasi terlebih dahulu untuk mengubahnya.'
            );
        }
    }

    /**
     * Tanggal awal setiap bulan terkunci setelah tanggal yang diberikan.
     *
     * @return Collection<int, string> tanggal Y-m-d, urut naik
     */
    public function awalBulanObatTerkunciSetelah(string $tanggal): Collection
    {
        return RekapitulasiValidasiGlobal::where('tahun', '>=', (int) substr($tanggal, 0, 4))
            ->sharedLock()
            ->get(['bulan', 'tahun'])
            ->map(fn ($kunci) => sprintf('%04d-%02d-01', $kunci->tahun, $kunci->bulan))
            ->filter(fn ($awal) => $awal > $tanggal)
            ->sort()
            ->values();
    }

    public function pastikanLaporanTerbuka(int $unitId, int $kategoriId, int $bulan, int $tahun): void
    {
        $disetujui = LaporanApproval::where('unit_id', $unitId)
            ->where('kategori_id', $kategoriId)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->sharedLock()
            ->exists();

        if ($disetujui) {
            throw new PeriodeTerkunciException(
                'Laporan '.$this->namaPeriode($bulan, $tahun).' sudah disetujui. Persetujuan harus dibatalkan oleh admin sebelum data diubah.'
            );
        }
    }

    public function namaPeriode(int $bulan, int $tahun): string
    {
        return Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y');
    }
}
