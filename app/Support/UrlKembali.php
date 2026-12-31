<?php

namespace App\Support;

/**
 * Menyaring `return_url` agar tautan "Kembali" tidak bisa diarahkan ke situs lain.
 */
class UrlKembali
{
    public static function aman(mixed $url, string $cadangan): string
    {
        // Browser membuang karakter kontrol dan menganggap "\" sebagai "/", sehingga keduanya ditolak
        if (! is_string($url) || preg_match('/[\x00-\x20\x7F\\\\]/', $url)) {
            return $cadangan;
        }

        $asal = request()->getSchemeAndHttpHost();
        $satuSitus = $url === $asal || str_starts_with($url, "$asal/");
        $relatif = str_starts_with($url, '/') && ! str_starts_with($url, '//');

        return $satuSitus || $relatif ? $url : $cadangan;
    }
}
