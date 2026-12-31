<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'unit_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('unit_id')->nullable()->constrained('units')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        // Kolom ini berisi data penempatan pengguna, jadi ikut aturan SkemaDasar::hapus()
        if (Schema::hasTable('users') && ! SkemaDasar::berisiData()) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['unit_id']);
                $table->dropColumn('unit_id');
            });
        }
    }
};
