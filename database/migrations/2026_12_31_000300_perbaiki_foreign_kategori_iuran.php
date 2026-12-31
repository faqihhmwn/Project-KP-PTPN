<?php

use App\Support\PemeriksaIntegritas;
use App\Support\SkemaDasar;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `kategori_iuran_id` semula merujuk `kategori_biayas`, sehingga iuran bisa
     * ditolak atau ikut terhapus karena perubahan pada tabel yang salah.
     */
    public function up(): void
    {
        PemeriksaIntegritas::pastikanTanpaYatim('rekap_bpjs_iurans');

        $this->arahkanKe('kategori_iurans');
    }

    public function down(): void
    {
        $this->arahkanKe('kategori_biayas');
    }

    private function arahkanKe(string $induk): void
    {
        SkemaDasar::lepasForeign('rekap_bpjs_iurans', 'kategori_iuran_id');

        Schema::table('rekap_bpjs_iurans', function (Blueprint $table) use ($induk) {
            $table->foreign('kategori_iuran_id')->references('id')->on($induk)->cascadeOnDelete();
        });
    }
};
