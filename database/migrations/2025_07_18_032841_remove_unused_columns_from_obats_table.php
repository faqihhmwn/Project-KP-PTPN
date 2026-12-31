<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `expired_date` sengaja dipertahankan karena masih dipakai form, daftar, dan export obat.
     */
    public function up(): void
    {
        $kolom = array_filter(
            ['stok_masuk', 'stok_keluar'],
            fn ($nama) => Schema::hasColumn('obats', $nama)
        );

        if ($kolom !== []) {
            Schema::dropColumns('obats', array_values($kolom));
        }
    }

    public function down(): void
    {
        // Kedua kolom tidak pernah dipakai aplikasi, jadi tidak dibuat ulang
    }
};
