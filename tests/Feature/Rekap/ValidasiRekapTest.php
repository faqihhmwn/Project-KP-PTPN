<?php

use App\Models\Admin;
use App\Models\RekapBiayaKesehatan;
use App\Models\RekapBpjsIuran;
use App\Models\RekapDanaKapitasi;
use Database\Seeders\DatabaseSeeder;

it('bisa diubah sebelum divalidasi dan terkunci sesudahnya', function (string $slug, string $model, string $kolom, string $kategori, int $jumlahKategori) {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(Admin::factory()->create(), 'admin');

    $isian = fn (int $nominal) => [$kolom => array_fill_keys(range(1, $jumlahKategori), $nominal), 'total_dana_masuk' => 0];
    $total = fn () => $model::whereNull($kategori)->sole();

    $this->post(route("rekap.$slug.store"), $isian(5_000_000) + ['bulan_id' => 1, 'tahun' => 2025])->assertSessionHasNoErrors();
    expect($total()->$kolom)->toEqual(5_000_000 * $jumlahKategori)->and($total()->validasi)->toBeFalse();

    $this->put(route("rekap.$slug.update", [2025, 1]), $isian(6_000_000))->assertSessionHas('success');
    expect($total()->$kolom)->toEqual(6_000_000 * $jumlahKategori);
    $this->get(route("rekap.$slug.index", ['tahun' => 2025]))->assertOk()->assertDontSee('Tervalidasi</span>', false);

    $this->put(route("rekap.$slug.validate", [2025, 1]))->assertSessionHas('success');
    expect($total()->validasi)->toBeTrue();
    $this->get(route("rekap.$slug.index", ['tahun' => 2025]))->assertOk()->assertSee('Tervalidasi</span>', false);

    $this->put(route("rekap.$slug.update", [2025, 1]), $isian(1))->assertSessionHas('error');
    $this->delete(route("rekap.$slug.destroy", [2025, 1]))->assertSessionHas('error');
    expect($total()->$kolom)->toEqual(6_000_000 * $jumlahKategori);
})->with([
    'regional' => ['regional', RekapBiayaKesehatan::class, 'total_biaya_kesehatan', 'kategori_biaya_id', 11],
    'bpjs' => ['bpjs', RekapBpjsIuran::class, 'total_iuran_bpjs', 'kategori_iuran_id', 6],
    'kapitasi' => ['kapitasi', RekapDanaKapitasi::class, 'total_biaya_kapitasi', 'kategori_kapitasi_id', 9],
]);
