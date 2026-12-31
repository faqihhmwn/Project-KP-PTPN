<?php

use App\Support\PemeriksaIntegritas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mencegah dua baris untuk periode dan kategori yang sama.
     *
     * Baris total disimpan dengan kategori NULL, sedangkan unique key MySQL/MariaDB
     * menganggap setiap NULL berbeda. Karena itu unique key dipasang pada kolom virtual
     * yang mengubah NULL menjadi 0. Kolomnya VIRTUAL, bukan STORED, karena MySQL melarang
     * kolom STORED pada kolom yang foreign key-nya memakai CASCADE atau SET NULL.
     */
    public function up(): void
    {
        // Periksa semua tabel dulu: perubahan struktur di MySQL tidak bisa dibatalkan di tengah jalan
        foreach (PemeriksaIntegritas::KUNCI_REKAP as $tabel => $kolom) {
            PemeriksaIntegritas::pastikanTanpaDuplikat($tabel, $kolom);
        }

        foreach (PemeriksaIntegritas::KUNCI_REKAP as $tabel => $kolom) {
            $kolomKunci = $this->kolomKunci($kolom);

            foreach ($kolomKunci as $asal => $kunci) {
                if (! Schema::hasColumn($tabel, $kunci)) {
                    Schema::table($tabel, function (Blueprint $table) use ($asal, $kunci) {
                        $table->unsignedBigInteger($kunci)->virtualAs("COALESCE($asal, 0)");
                    });
                }
            }

            if (! Schema::hasIndex($tabel, "{$tabel}_periode_unique")) {
                Schema::table($tabel, function (Blueprint $table) use ($tabel, $kolomKunci) {
                    $table->unique(['tahun', ...array_values($kolomKunci)], "{$tabel}_periode_unique");
                });
            }
        }
    }

    public function down(): void
    {
        foreach (PemeriksaIntegritas::KUNCI_REKAP as $tabel => $kolom) {
            Schema::table($tabel, fn (Blueprint $table) => $table->dropUnique("{$tabel}_periode_unique"));
            Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn(array_values($this->kolomKunci($kolom))));
        }
    }

    /**
     * @return array<string, string> kolom asal => kolom virtual
     */
    private function kolomKunci(array $kolom): array
    {
        $hasil = [];

        foreach (array_diff($kolom, ['tahun']) as $asal) {
            $hasil[$asal] = $asal === 'bulan_id' ? 'kunci_bulan' : 'kunci_kategori';
        }

        return $hasil;
    }
};
