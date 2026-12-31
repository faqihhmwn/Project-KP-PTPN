<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('input_manual', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->string('bulan', 10)->nullable();
            $table->year('tahun')->nullable();
            // Foreign key-nya dipasang setelah tabel laporan_bulanan dibuat
            $table->unsignedBigInteger('laporan_id')->nullable();
            $table->string('nama')->nullable();
            $table->string('jenis_disabilitas')->nullable();
            $table->string('status', 100)->nullable();
            $table->string('rentang_bulan', 100)->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
            $table->foreignId('subkategori_id')->nullable()->constrained('subkategori')->nullOnDelete()->cascadeOnUpdate();
            $table->text('keterangan')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('input_manual');
    }
};
