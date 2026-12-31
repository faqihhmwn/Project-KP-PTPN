<?php

use App\Support\PemeriksaIntegritas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NAMA = 'laporan_bulanan_periode_unique';

    /**
     * Satu angka per unit, periode, dan subkategori.
     *
     * Di sini NULL memang boleh berulang: `unit_id` menjadi NULL saat unit dihapus,
     * dan riwayat beberapa unit yang sudah dihapus tidak boleh saling bertabrakan.
     */
    public function up(): void
    {
        PemeriksaIntegritas::pastikanTanpaDuplikat('laporan_bulanan', PemeriksaIntegritas::KUNCI_LAPORAN, abaikanNull: true);

        if (! Schema::hasIndex('laporan_bulanan', self::NAMA)) {
            Schema::table('laporan_bulanan', fn (Blueprint $table) => $table->unique(PemeriksaIntegritas::KUNCI_LAPORAN, self::NAMA));
        }
    }

    public function down(): void
    {
        Schema::table('laporan_bulanan', fn (Blueprint $table) => $table->dropUnique(self::NAMA));
    }
};
