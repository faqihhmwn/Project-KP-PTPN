<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        SkemaDasar::buat('biaya_tersedias', function (Blueprint $table) {
            $table->id();
            $table->year('tahun');
            // PENTING: Tambahkan ->nullable() di sini dan ubah onDelete
            $table->foreignId('kategori_biaya_id')->nullable()->constrained('kategori_biayas')->onDelete('set null');
            $table->bigInteger('total_tersedia')->nullable();
            $table->timestamps();

            // PENTING: Tambahkan unique constraint untuk mencegah duplikasi
            $table->unique(['tahun', 'kategori_biaya_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SkemaDasar::hapus('biaya_tersedias');
    }
};