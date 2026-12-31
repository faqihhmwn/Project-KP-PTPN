<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Struktur sama dengan produksi. Foreign key dan tipe nominalnya diperbaiki
     * oleh migrasi `selaraskan_tabel_riwayat_obat`.
     */
    public function up(): void
    {
        SkemaDasar::buat('rekapitulasi_obats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('obat_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->dateTime('tanggal');
            $table->integer('stok_awal')->default(0);
            $table->integer('jumlah_keluar')->default(0);
            $table->integer('harga_satuan')->nullable();
            $table->integer('sisa_stok')->default(0);
            $table->integer('total_biaya')->default(0);
            $table->integer('bulan');
            $table->integer('tahun');
            $table->timestamps();

            $table->unique(['obat_id', 'tanggal', 'unit_id'], 'unique_obat_tanggal_unit');
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('rekapitulasi_obats');
    }
};
