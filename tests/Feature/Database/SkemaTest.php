<?php

use App\Models\Admin;
use App\Models\LaporanApproval;
use App\Models\LaporanBulanan;
use App\Models\Obat;
use App\Models\Unit;
use App\Support\SkemaDasar;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(fn () => $this->seed(DatabaseSeeder::class));

it('menolak baris total ganda walau kategorinya NULL', function (string $tabel, array $baris) {
    DB::table($tabel)->insert($baris);

    expect(fn () => DB::table($tabel)->insert($baris))->toThrow(UniqueConstraintViolationException::class);
})->with([
    'biaya kesehatan' => ['rekap_biaya_kesehatans', ['tahun' => 2025, 'bulan_id' => 1, 'kategori_biaya_id' => null]],
    'iuran BPJS' => ['rekap_bpjs_iurans', ['tahun' => 2025, 'bulan_id' => 1, 'kategori_iuran_id' => null]],
    'dana kapitasi' => ['rekap_dana_kapitasis', ['tahun' => 2025, 'bulan_id' => 1, 'kategori_kapitasi_id' => null]],
    'bulan dan kategori NULL' => ['rekap_dana_kapitasis', ['tahun' => 2025, 'bulan_id' => null, 'kategori_kapitasi_id' => null]],
    'biaya tersedia' => ['biaya_tersedias', ['tahun' => 2025, 'kategori_biaya_id' => null, 'total_tersedia' => 1]],
    'saldo awal' => ['sisa_saldo_kapitasis', ['tahun' => 2025, 'bulan_id' => null]],
]);

it('menolak angka laporan ganda untuk unit, periode, dan subkategori yang sama', function () {
    $baris = ['unit_id' => Unit::first()->id, 'kategori_id' => 2, 'subkategori_id' => 9, 'bulan' => '1', 'tahun' => 2025, 'jumlah' => 5];
    LaporanBulanan::create($baris);

    expect(fn () => LaporanBulanan::create($baris))->toThrow(UniqueConstraintViolationException::class);
});

it('merujuk kategori iuran yang benar', function () {
    // ID 11 ada di kategori_biayas, tetapi tidak ada di kategori_iurans
    expect(fn () => DB::table('rekap_bpjs_iurans')->insert(['tahun' => 2025, 'bulan_id' => 1, 'kategori_iuran_id' => 11]))
        ->toThrow(QueryException::class);
});

it('melindungi riwayat obat dari penghapusan permanen', function (string $tabel, array $kolom) {
    $unit = Unit::first();
    $obat = Obat::factory()->create(['unit_id' => $unit->id]);
    DB::table($tabel)->insert(['obat_id' => $obat->id, 'unit_id' => $unit->id] + $kolom);

    expect(fn () => $obat->forceDelete())->toThrow(QueryException::class);
})->with([
    'pemakaian' => ['rekapitulasi_obats', ['tanggal' => '2025-01-05', 'bulan' => 1, 'tahun' => 2025]],
    'penerimaan' => ['penerimaan_obats', ['tanggal_masuk' => '2025-01-05', 'jumlah_masuk' => 5]],
]);

it('tidak membuka kunci periode saat akun admin dihapus', function () {
    $admin = Admin::factory()->create();
    LaporanApproval::create(['unit_id' => Unit::first()->id, 'kategori_id' => 1, 'bulan' => 1, 'tahun' => 2025, 'approved_by' => $admin->id, 'approved_at' => now()]);
    DB::table('rekapitulasi_validasi_global')->insert(['bulan' => 1, 'tahun' => 2025, 'validated_by' => $admin->id]);

    $admin->delete();

    expect(LaporanApproval::sole()->approved_by)->toBeNull()
        ->and(DB::table('rekapitulasi_validasi_global')->sole()->validated_by)->toBeNull();
});

it('tidak menghapus tabel saat rollback jika basis data berisi data', function () {
    SkemaDasar::hapus('cache_locks');

    expect(Schema::hasTable('cache_locks'))->toBeTrue();
});
