<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Pembantu migrasi tabel dasar.
 *
 * Sebagian besar tabel di server produksi dibuat manual, bukan lewat migrasi.
 * Karena itu `migrate` harus melewati tabel yang sudah ada, dan `migrate:rollback`
 * tidak boleh menghapus tabel yang berisi data.
 */
class SkemaDasar
{
    /** Tabel induk: jika semuanya kosong, basis data dianggap belum berisi data. */
    private const TABEL_PENANDA = ['units', 'users', 'admins', 'kategori', 'obats', 'laporan_bulanan'];

    /**
     * Buat tabel hanya jika belum ada.
     */
    public static function buat(string $tabel, Closure $definisi): void
    {
        if (! Schema::hasTable($tabel)) {
            Schema::create($tabel, $definisi);
        }
    }

    /**
     * Hapus tabel, kecuali basis data sudah berisi data.
     *
     * Untuk mengosongkan basis data lokal, pakai `php artisan migrate:fresh`.
     */
    public static function hapus(string ...$tabel): void
    {
        if (self::berisiData()) {
            Log::warning('Rollback melewati tabel dasar karena basis data berisi data.', ['tabel' => $tabel]);

            return;
        }

        foreach ($tabel as $nama) {
            Schema::dropIfExists($nama);
        }
    }

    public static function berisiData(): bool
    {
        foreach (self::TABEL_PENANDA as $tabel) {
            if (Schema::hasTable($tabel) && DB::table($tabel)->exists()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Lepas foreign key berdasarkan kolomnya.
     *
     * Nama constraint di produksi tidak mengikuti pola Laravel (misalnya
     * `penerimaan_obats_ibfk_1`), jadi namanya dicari dulu.
     */
    public static function lepasForeign(string $tabel, string $kolom): void
    {
        foreach (Schema::getForeignKeys($tabel) as $foreign) {
            if ($foreign['columns'] === [$kolom]) {
                // SQLite tidak menyimpan nama constraint, sehingga dilepas lewat kolom
                Schema::table($tabel, fn ($table) => $table->dropForeign($foreign['name'] ?? [$kolom]));
            }
        }
    }
}
