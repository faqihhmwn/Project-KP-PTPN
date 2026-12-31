<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Obat yang dihapus hanya disembunyikan, supaya riwayat pemakaian dan penerimaannya
     * tetap terbaca di analisis dan export.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('obats', 'deleted_at')) {
            Schema::table('obats', fn (Blueprint $table) => $table->softDeletes());
        }
    }

    /**
     * Perhatian: obat yang sudah dihapus akan muncul lagi di daftar.
     */
    public function down(): void
    {
        Schema::table('obats', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
