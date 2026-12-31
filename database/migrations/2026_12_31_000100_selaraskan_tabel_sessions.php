<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Versi awal migrasi membuat `sessions.unit_id`, padahal driver sesi Laravel menulis `user_id`.
     * Isi tabel ini hanya sesi login, jadi aman dibuat ulang. Di produksi kolomnya sudah benar.
     */
    public function up(): void
    {
        if (Schema::hasColumn('sessions', 'user_id')) {
            return;
        }

        Schema::dropIfExists('sessions');
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        // Bentuk lama tidak bisa dipakai login, jadi tidak dikembalikan
    }
};
