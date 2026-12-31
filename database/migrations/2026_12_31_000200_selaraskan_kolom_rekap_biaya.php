<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KOLOM_NOMINAL = [
        'rekap_biaya_kesehatans' => 'total_biaya_kesehatan',
        'rekap_bpjs_iurans' => 'total_iuran_bpjs',
        'rekap_dana_kapitasis' => 'total_biaya_kapitasi',
        'biaya_tersedias' => 'total_tersedia',
    ];

    /**
     * Menyamakan basis data lokal lama dengan produksi: nominal `bigint` (semula
     * `decimal(8,2)`, maksimal Rp999.999) dan kolom `validasi`.
     */
    public function up(): void
    {
        foreach (self::KOLOM_NOMINAL as $tabel => $kolom) {
            if (Schema::getColumnType($tabel, $kolom) !== 'bigint') {
                Schema::table($tabel, fn (Blueprint $table) => $table->bigInteger($kolom)->nullable()->change());
            }

            if ($tabel !== 'biaya_tersedias' && ! Schema::hasColumn($tabel, 'validasi')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->boolean('validasi')->default(false));
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: `decimal(8,2)` akan memotong nominal yang sudah tersimpan
    }
};
