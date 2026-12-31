<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('obats', function (Blueprint $table) {
            $table->id();
            $table->string('nama_obat');
            $table->string('jenis_obat')->nullable();
            $table->date('expired_date')->nullable();
            $table->decimal('harga_satuan', 15, 2)->default(0);
            $table->string('satuan');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            // NULL berarti data induk milik admin, bukan milik unit
            $table->foreignId('unit_id')->nullable()->constrained('units')->cascadeOnDelete();
            $table->integer('stok_awal')->default(0);
            $table->integer('stok_sisa')->nullable();
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('obats');
    }
};
