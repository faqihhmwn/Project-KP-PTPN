<?php

namespace App\Support;

/**
 * Satu sumber nama bulan untuk semua halaman dan export.
 *
 * Tidak memakai Carbon agar hasilnya tetap Bahasa Indonesia apa pun isi APP_LOCALE.
 */
class NamaBulan
{
    public const SEMUA = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function dari(int|string|null $bulan): string
    {
        return self::SEMUA[(int) $bulan] ?? '-';
    }

    /**
     * Bulan dan tahun, misalnya "Maret 2025".
     */
    public static function periode(int|string $bulan, int|string $tahun): string
    {
        return self::dari($bulan).' '.$tahun;
    }
}
