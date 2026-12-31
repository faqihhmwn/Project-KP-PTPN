<?php

use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    /**
     * Catatan setiap perubahan stok. Barisnya hanya ditambah, tidak pernah diubah.
     *
     * Seperti tabel riwayat obat lain, `user_id` merujuk akun unit dan `admin_id` merujuk
     * akun admin; hanya satu yang terisi.
     */
    public function up(): void
    {
        SkemaDasar::buat('riwayat_stok_obats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('obat_id')->constrained('obats')->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('jenis', 20)->comment('stok_awal, penerimaan, atau pemakaian');
            $table->date('tanggal')->comment('Tanggal transaksi, bukan tanggal pencatatan');
            $table->integer('jumlah_sebelum');
            $table->integer('jumlah_sesudah');
            $table->integer('stok_sebelum')->comment('Total sisa stok sebelum perubahan');
            $table->integer('stok_sesudah')->comment('Total sisa stok setelah perubahan');
            $table->timestamp('created_at')->nullable();

            $table->index(['obat_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        SkemaDasar::hapus('riwayat_stok_obats');
    }
};
