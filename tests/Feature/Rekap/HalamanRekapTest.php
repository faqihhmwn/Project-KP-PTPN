<?php

use App\Models\Admin;
use App\Models\BiayaTersedia;
use App\Models\DanaMasuk;
use App\Models\RekapBiayaKesehatan;
use App\Models\RekapBpjsIuran;
use App\Models\RekapDanaKapitasi;
use App\Models\SisaSaldoKapitasi;
use Database\Seeders\DatabaseSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

/*
 * Nominal contoh: bulan x 1.000.000 + ID kategori, untuk Januari dan April 2025.
 * Tahun 2024 diisi angka lain untuk memastikan datanya tidak ikut terbaca.
 */

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->isi = function (string $model, string $kategori, string $nilai, int $jumlahKategori) {
        foreach ([[2025, 4], [2025, 1], [2024, 1]] as [$tahun, $bulan]) {
            $nominal = fn (int $id) => $tahun === 2024 ? 7 : $bulan * 1_000_000 + $id;

            foreach (range(1, $jumlahKategori) as $id) {
                $model::create(['tahun' => $tahun, 'bulan_id' => $bulan, $kategori => $id, $nilai => $nominal($id)]);
            }
            $model::create(['tahun' => $tahun, 'bulan_id' => $bulan, $kategori => null, $nilai => array_sum(array_map($nominal, range(1, $jumlahKategori)))]);
        }
    };
    $this->baris = fn (int $bulan, int $jumlahKategori) => array_map(fn ($id) => $bulan * 1_000_000 + $id, range(1, $jumlahKategori));
    $this->lembar = fn (string $url, string $berkas) => tap(
        $this->get($url)->assertOk()->assertDownload($berkas)->baseResponse->getFile()->getPathname(),
        fn ($path) => $this->excel = IOFactory::load($path)->getActiveSheet()
    );
    // Angka apa adanya; sel nol memang dibiarkan kosong
    $this->sel = fn (string $rentang) => array_map(fn ($baris) => array_map(fn ($nilai) => $nilai ?? 0, $baris), $this->excel->rangeToArray($rentang, null, true, false));
    $this->rupiah = fn (int $nilai) => number_format($nilai, 0, ',', '.');
});

it('menampilkan rekap regional beserta anggarannya', function () {
    ($this->isi)(RekapBiayaKesehatan::class, 'kategori_biaya_id', 'total_biaya_kesehatan', 11);
    BiayaTersedia::create(['tahun' => 2025, 'kategori_biaya_id' => 1, 'total_tersedia' => 10_000_004]);
    BiayaTersedia::create(['tahun' => 2025, 'kategori_biaya_id' => null, 'total_tersedia' => 110_000_264]);

    $this->get('/rekap/regional')->assertOk()->assertSee('Silakan pilih Tahun')->assertDontSee('Data Tersimpan');
    $this->get('/rekap/regional?tahun=2025')->assertOk()
        // Urut bulan walau April disimpan lebih dulu
        ->assertSeeInOrder(['Januari 2025', '1.000.001', '1.000.011', ($this->rupiah)(11_000_066), 'April 2025', '4.000.001', ($this->rupiah)(44_000_066)])
        ->assertSeeInOrder(['TOTAL', '5.000.002', '5.000.022', ($this->rupiah)(55_000_132), 'JUMLAH ANGGARAN', '10.000.004', '110.000.264', 'REKAP 1 TAHUN', '50.00%', '0.00%', '50.00%'])
        ->assertDontSee('Januari 2024');
});

it('mengekspor rekap regional', function () {
    ($this->isi)(RekapBiayaKesehatan::class, 'kategori_biaya_id', 'total_biaya_kesehatan', 11);
    BiayaTersedia::create(['tahun' => 2025, 'kategori_biaya_id' => 1, 'total_tersedia' => 10_000_004]);
    ($this->lembar)('/rekap/regional/rekap-biaya-kesehatan/export?tahun=2025', 'rekap_biaya_kesehatan_2025.xlsx');

    expect($this->excel->getTitle())->toBe('Rekap Biaya Kesehatan')
        ->and($this->excel->getHighestDataRow())->toBe(17)
        ->and(($this->sel)('A3:M3'))->toEqual([['Januari', ...($this->baris)(1, 11), 11_000_066]])
        ->and(($this->sel)('A4:M4'))->toEqual([['Februari', ...array_fill(0, 12, 0)]])
        ->and(($this->sel)('A6:M6'))->toEqual([['April', ...($this->baris)(4, 11), 44_000_066]])
        ->and(($this->sel)('A15:M15'))->toEqual([['TOTAL', ...array_map(fn ($id) => 5_000_000 + 2 * $id, range(1, 11)), 55_000_132]])
        ->and(($this->sel)('A16:M16'))->toEqual([['JUMLAH', 10_000_004, ...array_fill(0, 10, 0), 10_000_004]])
        ->and(($this->sel)('A17:C17'))->toEqual([['REKAP 1 TAHUN', '50%', '0%']])
        ->and(array_values($this->excel->getMergeCells()))->toEqualCanonicalizing(['B1:J1', 'A1:A2', 'M1:M2'])
        ->and($this->excel->getStyle('B3')->getNumberFormat()->getFormatCode())->toBe('#,##0.00');
});

it('menampilkan dan mengekspor rekap BPJS', function () {
    ($this->isi)(RekapBpjsIuran::class, 'kategori_iuran_id', 'total_iuran_bpjs', 6);

    $this->get('/rekap/bpjs?tahun=2025')->assertOk()
        ->assertSeeInOrder(['Januari 2025', '1.000.001', '1.000.006', '6.000.021', 'April 2025', '24.000.021', '5.000.002', '30.000.042'])
        ->assertDontSee('Januari 2024');

    ($this->lembar)('/rekap/bpjs/bpjs/export?tahun=2025', 'rekap_iuran_bpjs_2025.xlsx');
    expect($this->excel->getTitle())->toBe('Rekap Iuran BPJS')
        ->and($this->excel->getHighestDataColumn().$this->excel->getHighestDataRow())->toBe('H15')
        ->and(($this->sel)('A3:H3'))->toEqual([['Januari', ...($this->baris)(1, 6), 6_000_021]])
        ->and(($this->sel)('A15:H15'))->toEqual([['Jumlah', ...array_map(fn ($id) => 5_000_000 + 2 * $id, range(1, 6)), 30_000_042]])
        ->and(array_values($this->excel->getMergeCells()))->toEqualCanonicalizing(['B1:G1', 'A1:A2', 'H1:H2']);
});

it('menampilkan dan mengekspor rekap kapitasi dengan saldo berjalan', function () {
    ($this->isi)(RekapDanaKapitasi::class, 'kategori_kapitasi_id', 'total_biaya_kapitasi', 9);
    SisaSaldoKapitasi::create(['tahun' => 2025, 'bulan_id' => null, 'saldo_awal_tahun' => 20_000_000]);
    DanaMasuk::create(['tahun' => 2025, 'bulan_id' => 1, 'total_dana_masuk' => 5_000_000]);
    DanaMasuk::create(['tahun' => 2025, 'bulan_id' => 2, 'total_dana_masuk' => 3_000_000]);

    // Saldo: 20 juta + 5 juta - 9.000.045, lalu + 3 juta di Februari, lalu - 36.000.045 di April
    $this->get('/rekap/kapitasi?tahun=2025')->assertOk()
        ->assertSeeInOrder(['Sisa Saldo Awal Tahun', '20.000.000', 'Sisa Saldo Saat Ini', '-17.000.090'])
        ->assertSeeInOrder(['Januari 2025', '5.000.000', '1.000.001', '9.000.045', 'April 2025', '36.000.045', 'TOTAL BIAYA', '8.000.000', '5.000.002', '45.000.090'])
        ->assertSeeInOrder(['Rincian Sisa Saldo', 'Januari', '15.999.955', 'Februari', '18.999.955', 'Maret', '18.999.955', 'April', '-17.000.090', 'Desember', '-17.000.090']);

    ($this->lembar)('/rekap/kapitasi/kapitasi/export?tahun=2025', 'biaya_pemakaian_kapitasi_2025.xlsx');
    expect($this->excel->getTitle())->toBe('Biaya Pemakaian Dana Kapitasi')
        ->and($this->excel->getHighestDataColumn().$this->excel->getHighestDataRow())->toBe('M16')
        ->and($this->excel->getCell('M3')->getValue())->toEqual(20_000_000)
        ->and(($this->sel)('A4:M4'))->toEqual([['Januari', 5_000_000, ...($this->baris)(1, 9), 9_000_045, 15_999_955]])
        ->and(($this->sel)('A5:M5'))->toEqual([['Februari', 3_000_000, ...array_fill(0, 10, 0), 18_999_955]])
        ->and(($this->sel)('A16:M16'))->toEqual([['TOTAL BIAYA', 8_000_000, ...array_map(fn ($id) => 5_000_000 + 2 * $id, range(1, 9)), 45_000_090, -17_000_090]])
        ->and(array_values($this->excel->getMergeCells()))->toEqualCanonicalizing(['C1:K1', 'A1:A2', 'B1:B2', 'L1:L2', 'M1:M2']);
});
