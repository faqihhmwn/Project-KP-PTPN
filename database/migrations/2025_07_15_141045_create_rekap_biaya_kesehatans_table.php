<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('rekap_biaya_kesehatans', function (Blueprint $table) {
            $table->id();
            $table->year('tahun');
            $table->foreignId('bulan_id')->nullable()->constrained('bulans')->onDelete('cascade');
            $table->foreignId('kategori_biaya_id')->nullable()->constrained('kategori_biayas')->onDelete('cascade');
            $table->bigInteger('total_biaya_kesehatan')->nullable();
            $table->boolean('validasi')->default(false);
            // Tiga boolean untuk menandakan cakupan
            $table->boolean('cakupan_semua_bulan')->default(false);
            $table->boolean('cakupan_semua_kategori')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SkemaDasar::hapus('rekap_biaya_kesehatans');
    }
};
