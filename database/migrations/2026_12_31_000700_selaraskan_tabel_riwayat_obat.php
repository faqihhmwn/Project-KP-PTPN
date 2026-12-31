<?php

use App\Support\PemeriksaIntegritas;
use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pencatat riwayat disimpan di dua kolom karena akun unit dan admin ada di tabel berbeda:
     * `user_id` merujuk `users`, `admin_id` merujuk `admins`. Hanya satu yang terisi, sesuai
     * akun yang terakhir menyimpan. Data lama dibiarkan karena pencatat aslinya tidak bisa
     * dipastikan.
     */
    public function up(): void
    {
        PemeriksaIntegritas::pastikanTanpaYatim('rekapitulasi_obats');

        foreach (['rekapitulasi_obats', 'penerimaan_obats'] as $tabel) {
            if (! Schema::hasColumn($tabel, 'admin_id')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->foreignId('admin_id')->nullable()->after('user_id')->constrained('admins')->nullOnDelete();
                });
            }
        }

        // Harga di `obats` memakai desimal, sedangkan kolom int di sini membulatkannya
        Schema::table('rekapitulasi_obats', function (Blueprint $table) {
            $table->decimal('harga_satuan', 15, 2)->nullable()->change();
            $table->decimal('total_biaya', 15, 2)->default(0)->change();
        });

        foreach (['obat_id', 'user_id', 'unit_id'] as $kolom) {
            SkemaDasar::lepasForeign('rekapitulasi_obats', $kolom);
        }

        Schema::table('rekapitulasi_obats', function (Blueprint $table) {
            $table->foreign('obat_id')->references('id')->on('obats')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
        });

        if (! Schema::hasIndex('rekapitulasi_obats', 'rekapitulasi_obats_periode_index')) {
            Schema::table('rekapitulasi_obats', function (Blueprint $table) {
                $table->index(['tahun', 'bulan', 'unit_id'], 'rekapitulasi_obats_periode_index');
            });
        }

        // Semula CASCADE: menghapus obat ikut menghapus riwayat penerimaannya
        SkemaDasar::lepasForeign('penerimaan_obats', 'obat_id');
        Schema::table('penerimaan_obats', function (Blueprint $table) {
            $table->foreign('obat_id')->references('id')->on('obats')->restrictOnDelete();
        });
    }

    /**
     * Tipe desimal tidak dikembalikan ke int karena akan membuang angka di belakang koma.
     */
    public function down(): void
    {
        SkemaDasar::lepasForeign('penerimaan_obats', 'obat_id');
        Schema::table('penerimaan_obats', function (Blueprint $table) {
            $table->foreign('obat_id')->references('id')->on('obats')->cascadeOnDelete();
        });

        foreach (['obat_id', 'user_id', 'unit_id'] as $kolom) {
            SkemaDasar::lepasForeign('rekapitulasi_obats', $kolom);
        }

        Schema::table('rekapitulasi_obats', fn (Blueprint $table) => $table->dropIndex('rekapitulasi_obats_periode_index'));

        foreach (['rekapitulasi_obats', 'penerimaan_obats'] as $tabel) {
            SkemaDasar::lepasForeign($tabel, 'admin_id');
            Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('admin_id'));
        }
    }
};
