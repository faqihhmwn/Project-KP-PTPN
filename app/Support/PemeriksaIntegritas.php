<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Mencari data ganda dan data yatim yang akan menggagalkan unique key atau foreign key.
 *
 * Dipakai oleh migrasi penyelarasan dan command `data:cek-integritas`.
 */
class PemeriksaIntegritas
{
    /**
     * Rekap biaya: baris dengan bulan/kategori NULL adalah baris total,
     * jadi NULL dihitung sebagai nilai biasa.
     */
    public const KUNCI_REKAP = [
        'rekap_biaya_kesehatans' => ['tahun', 'bulan_id', 'kategori_biaya_id'],
        'rekap_bpjs_iurans' => ['tahun', 'bulan_id', 'kategori_iuran_id'],
        'rekap_dana_kapitasis' => ['tahun', 'bulan_id', 'kategori_kapitasi_id'],
        'biaya_tersedias' => ['tahun', 'kategori_biaya_id'],
        'sisa_saldo_kapitasis' => ['tahun', 'bulan_id'],
    ];

    /** Satu angka per unit, periode, dan subkategori. */
    public const KUNCI_LAPORAN = ['tahun', 'bulan', 'unit_id', 'kategori_id', 'subkategori_id'];

    /** Kolom yang merujuk tabel induk, tetapi belum dijaga foreign key yang benar di produksi. */
    public const RELASI = [
        ['rekap_bpjs_iurans', 'kategori_iuran_id', 'kategori_iurans'],
        ['rekapitulasi_obats', 'obat_id', 'obats'],
        ['rekapitulasi_obats', 'user_id', 'users'],
        ['rekapitulasi_obats', 'unit_id', 'units'],
        ['rekapitulasi_validasi_global', 'validated_by', 'admins'],
    ];

    /**
     * Kelompok baris yang nilainya sama pada semua kolom kunci.
     */
    public static function duplikat(string $tabel, array $kolom, bool $abaikanNull = false): Collection
    {
        if (! Schema::hasTable($tabel)) {
            return collect();
        }

        return DB::table($tabel)
            ->select($kolom)
            ->selectRaw('COUNT(*) AS jumlah_baris')
            ->when($abaikanNull, fn ($query) => $query->whereNotNull($kolom))
            ->groupBy($kolom)
            ->havingRaw('COUNT(*) > 1')
            ->get();
    }

    /**
     * Baris yang merujuk induk yang sudah tidak ada.
     */
    public static function yatim(string $tabel, string $kolom, string $induk)
    {
        return DB::table($tabel)
            ->whereNotNull($kolom)
            ->whereNotExists(fn ($query) => $query->from($induk)->whereColumn("$induk.id", "$tabel.$kolom"));
    }

    public static function pastikanTanpaDuplikat(string $tabel, array $kolom, bool $abaikanNull = false): void
    {
        $jumlah = self::duplikat($tabel, $kolom, $abaikanNull)->count();

        if ($jumlah > 0) {
            throw new RuntimeException(
                "Migrasi dihentikan: ada $jumlah kelompok data ganda di `$tabel`. ".
                'Lihat rinciannya dengan `php artisan data:cek-integritas`, rapikan, lalu jalankan `migrate` lagi.'
            );
        }
    }

    public static function pastikanTanpaYatim(string $tabel): void
    {
        foreach (self::RELASI as [$anak, $kolom, $induk]) {
            if ($anak !== $tabel) {
                continue;
            }

            $jumlah = self::yatim($anak, $kolom, $induk)->count();

            if ($jumlah > 0) {
                throw new RuntimeException(
                    "Migrasi dihentikan: $jumlah baris `$anak.$kolom` merujuk `$induk` yang sudah tidak ada. ".
                    'Lihat rinciannya dengan `php artisan data:cek-integritas`, lalu jalankan `migrate` lagi.'
                );
            }
        }
    }
}
