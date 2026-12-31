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
        SkemaDasar::buat('kategori_biayas', function (Blueprint $table) {
            $table->id();
            $table->string('nama'); 
            $table->timestamps();        
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SkemaDasar::hapus('kategori_biayas');
    }
};
