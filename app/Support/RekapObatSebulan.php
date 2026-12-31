<?php

namespace App\Support;

use App\Models\Obat;
use App\Models\RekapitulasiObat;
use Illuminate\Support\Collection;

/**
 * Pemakaian dan penerimaan satu obat selama satu bulan, dipakai halaman rekapitulasi dan export.
 *
 * Datanya sudah dimuat sekaligus oleh StokObatService::rekapSebulan(), jadi kelas ini
 * tidak menjalankan query. Semua tanggal berbentuk teks Y-m-d.
 */
class RekapObatSebulan
{
    /**
     * @param  Collection<string, RekapitulasiObat>  $pemakaian  per tanggal, terurut
     * @param  Collection<string, int>  $penerimaan  jumlah masuk per tanggal
     */
    public function __construct(
        public readonly Obat $obat,
        public readonly int $stokAwal,
        private Collection $pemakaian,
        private Collection $penerimaan,
    ) {}

    public function keluar(string $tanggal): int
    {
        return $this->pemakaian->get($tanggal)->jumlah_keluar ?? 0;
    }

    public function masuk(string $tanggal): int
    {
        return $this->penerimaan->get($tanggal, 0);
    }

    public function harga(string $tanggal): float
    {
        return $this->obat->hargaPada($this->pemakaian->get($tanggal));
    }

    /**
     * Harga yang ditampilkan untuk bulan ini: harga pada pemakaian pertamanya.
     */
    public function hargaBulanIni(): float
    {
        return $this->obat->hargaPada($this->pemakaian->firstWhere('jumlah_keluar', '>', 0));
    }

    public function totalKeluar(): int
    {
        return $this->pemakaian->sum('jumlah_keluar');
    }

    public function totalMasuk(): int
    {
        return $this->penerimaan->sum();
    }

    public function sisaStok(): int
    {
        return $this->stokAwal + $this->totalMasuk() - $this->totalKeluar();
    }

    /**
     * Biaya untuk layar. Pemakaian lama yang belum punya harga diperkirakan dengan harga sekarang.
     */
    public function totalBiaya(): float
    {
        return $this->pemakaian->sum(fn ($rekap) => $rekap->jumlah_keluar * $this->obat->hargaPada($rekap));
    }

    /**
     * Biaya untuk laporan resmi: hanya memakai harga yang benar-benar tercatat, tanpa perkiraan.
     */
    public function totalBiayaTercatat(): float
    {
        return $this->pemakaian->sum(fn ($rekap) => $rekap->jumlah_keluar * ($rekap->harga_satuan ?? 0));
    }
}
