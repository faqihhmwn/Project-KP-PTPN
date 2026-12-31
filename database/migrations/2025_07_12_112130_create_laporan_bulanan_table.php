<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('laporan_bulanan')) {
            return;
        }

        Schema::create('laporan_bulanan', function (Blueprint $table) {
            $table->id();
            $table->string('bulan', 20);
            $table->year('tahun');
            $table->foreignId('kategori_id')->constrained('kategori')->cascadeOnDelete();
            $table->foreignId('subkategori_id')->nullable()->constrained('subkategori')->nullOnDelete();
            $table->integer('jumlah')->nullable()->default(0);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('input_manual_id')->nullable()->constrained('input_manual')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::table('input_manual', function (Blueprint $table) {
            $table->foreign('laporan_id')->references('id')->on('laporan_bulanan')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        if (! SkemaDasar::berisiData()) {
            // Kedua tabel saling merujuk, jadi salah satu foreign key dilepas dulu
            SkemaDasar::lepasForeign('input_manual', 'laporan_id');
        }

        SkemaDasar::hapus('laporan_bulanan');
    }
};
