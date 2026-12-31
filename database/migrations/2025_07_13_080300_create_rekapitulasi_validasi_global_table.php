<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('rekapitulasi_validasi_global', function (Blueprint $table) {
            $table->id();
            $table->tinyInteger('bulan');
            $table->smallInteger('tahun');
            $table->timestamp('validated_at')->nullable();
            $table->unsignedBigInteger('validated_by')->nullable();
            $table->timestamps();

            $table->unique(['bulan', 'tahun'], 'unique_bulan_tahun');
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('rekapitulasi_validasi_global');
    }
};
