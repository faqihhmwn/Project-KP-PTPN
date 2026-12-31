<?php

use App\Support\PemeriksaIntegritas;
use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `validations` adalah sisa rancangan lama yang tidak dipakai kode mana pun. Tabelnya
     * tidak dibuat di instalasi baru dan tidak dihapus di produksi, hanya disamakan charset-nya.
     */
    private const TABEL_UTF8MB3 = ['laporan_approvals', 'penerimaan_obats', 'rekapitulasi_validasi_global', 'validations'];

    /**
     * Menghapus akun admin tidak boleh membuka kunci periode. Karena itu semua kolom
     * "disetujui/divalidasi oleh" merujuk `admins` dengan SET NULL.
     */
    public function up(): void
    {
        PemeriksaIntegritas::pastikanTanpaYatim('rekapitulasi_validasi_global');

        $this->ubahKeUtf8mb4();

        SkemaDasar::lepasForeign('laporan_approvals', 'approved_by');
        Schema::table('laporan_approvals', function (Blueprint $table) {
            $table->unsignedBigInteger('approved_by')->nullable()->change();
            // Tanpa ON UPDATE, agar waktu persetujuan tidak bergeser saat baris diubah
            $table->timestamp('approved_at')->useCurrent()->change();
        });
        Schema::table('laporan_approvals', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('admins')->nullOnDelete();
        });

        SkemaDasar::lepasForeign('rekapitulasi_validasi_global', 'validated_by');
        Schema::table('rekapitulasi_validasi_global', function (Blueprint $table) {
            $table->foreign('validated_by')->references('id')->on('admins')->nullOnDelete();
        });
    }

    /**
     * `approved_by` tetap nullable dan charset tetap utf8mb4, karena mengembalikannya
     * bisa gagal atau merusak data yang sudah tersimpan.
     */
    public function down(): void
    {
        SkemaDasar::lepasForeign('rekapitulasi_validasi_global', 'validated_by');

        SkemaDasar::lepasForeign('laporan_approvals', 'approved_by');
        Schema::table('laporan_approvals', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('admins')->cascadeOnDelete();
        });
    }

    private function ubahKeUtf8mb4(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABEL_UTF8MB3 as $tabel) {
            if (Schema::hasTable($tabel)) {
                DB::statement("ALTER TABLE `$tabel` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        }

        // CONVERT memperbesar TEXT menjadi MEDIUMTEXT; kembalikan ke tipe semula
        Schema::table('penerimaan_obats', fn (Blueprint $table) => $table->text('catatan')->nullable()->change());
    }
};
