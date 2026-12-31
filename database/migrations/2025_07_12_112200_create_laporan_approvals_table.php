<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('laporan_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->cascadeOnDelete();
            $table->string('bulan', 2);
            $table->year('tahun');
            $table->foreignId('approved_by')->constrained('admins')->cascadeOnDelete();
            $table->timestamp('approved_at')->useCurrent();
            $table->timestamps();

            $table->unique(['unit_id', 'kategori_id', 'bulan', 'tahun'], 'approval_unique');
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('laporan_approvals');
    }
};
