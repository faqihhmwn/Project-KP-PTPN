<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        SkemaDasar::buat('bulans', function (Blueprint $table) {
            $table->id();
            $table->string('nama'); 
            $table->timestamps();
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('bulans');
    }
};
