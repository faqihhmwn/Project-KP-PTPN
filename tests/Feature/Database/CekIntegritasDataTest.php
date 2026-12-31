<?php

use App\Models\Obat;
use App\Models\RekapitulasiObat;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Meniru data lama: baris yang dibuat sebelum foreign key dipasang.
 */
function sisipkanTanpaForeign(string $tabel, array $baris): void
{
    if (DB::getDriverName() === 'sqlite') {
        DB::statement('PRAGMA defer_foreign_keys = ON');
        DB::table($tabel)->insert($baris);

        return;
    }

    Schema::withoutForeignKeyConstraints(fn () => DB::table($tabel)->insert($baris));
}

it('sukses jika data bersih', function () {
    $this->artisan('data:cek-integritas')->assertSuccessful();
});

it('melaporkan data yatim, lalu mengarsipkannya tanpa menghapus riwayat', function () {
    $unit = Unit::create(['nama' => 'UNIT UJI']);
    sisipkanTanpaForeign('rekapitulasi_obats', [
        'obat_id' => 999, 'unit_id' => $unit->id, 'user_id' => 888, 'tanggal' => '2025-01-05',
        'jumlah_keluar' => 4, 'harga_satuan' => 2000, 'bulan' => 1, 'tahun' => 2025,
    ]);

    $this->artisan('data:cek-integritas')->expectsOutputToContain('rekapitulasi_obats.obat_id')->assertFailed();
    $this->artisan('data:cek-integritas', ['--perbaiki-yatim' => true])->assertSuccessful();

    $rekap = RekapitulasiObat::sole();
    expect($rekap->user_id)->toBeNull()
        ->and($rekap->jumlah_keluar)->toEqual(4)
        ->and($rekap->obat->nama_obat)->toBe('OBAT TERHAPUS #999')
        ->and(Obat::find(999))->toBeNull();
});
