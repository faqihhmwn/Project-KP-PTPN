<?php

use App\Models\Admin;
use App\Models\InputManual;
use App\Models\LaporanApproval;
use App\Models\LaporanBulanan;
use App\Models\Obat;
use App\Models\PenerimaanObat;
use App\Models\RekapitulasiObat;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\SubKategoriSeeder;

/** slug laporan => [kategori_id, salah satu subkategori_id] */
const LAPORAN = [
    'kependudukan' => [1, 1], 'penyakit' => [2, 9], 'opname' => [3, 25], 'penyakit-kronis' => [4, 29],
    'konsultasi-klinik' => [5, 39], 'cuti-sakit' => [6, 41], 'peserta-kb' => [7, 43], 'metode-kb' => [8, 50],
    'kehamilan' => [9, 56], 'imunisasi' => [10, 59], 'kematian' => [11, 68], 'klaim-asuransi' => [12, 72],
    'kecelakaan-kerja' => [13, 74], 'sakit-berkepanjangan' => [14, 78], 'absensi-dokter-honorer' => [15, 80],
];

beforeEach(function () {
    $this->seed([KategoriSeeder::class, SubKategoriSeeder::class]);

    $this->unitA = Unit::create(['nama' => 'UNIT ALFA']);
    $this->unitB = Unit::create(['nama' => 'UNIT BETA']);
    $this->penggunaA = penggunaUnit($this->unitA);
    $this->admin = Admin::factory()->create();

    foreach ([[$this->unitA, 'ALFA'], [$this->unitB, 'BETA']] as [$unit, $nama]) {
        $obat = Obat::factory()->create(['nama_obat' => "OBAT $nama", 'unit_id' => $unit->id]);
        RekapitulasiObat::create(['obat_id' => $obat->id, 'unit_id' => $unit->id, 'tanggal' => '2025-03-05', 'bulan' => 3, 'tahun' => 2025, 'jumlah_keluar' => 5]);
        InputManual::create(['unit_id' => $unit->id, 'subkategori_id' => 82, 'nama' => "PEKERJA $nama", 'status' => 'Tetap', 'bulan' => 3, 'tahun' => 2025]);

        foreach (LAPORAN as [$kategori, $subkategori]) {
            LaporanBulanan::create(['unit_id' => $unit->id, 'kategori_id' => $kategori, 'subkategori_id' => $subkategori, 'bulan' => 3, 'tahun' => 2025, 'jumlah' => 7]);
        }
    }

    $this->obatA = Obat::where('nama_obat', 'OBAT ALFA')->sole();
    $this->obatB = Obat::where('nama_obat', 'OBAT BETA')->sole();
});

it('mengarahkan tamu ke login di semua route obat', function () {
    $diperiksa = 0;

    foreach (app('router')->getRoutes() as $route) {
        if (! preg_match('#^(admin/)?obat(/|$)#', $route->uri())) {
            continue;
        }

        foreach (array_diff($route->methods(), ['HEAD']) as $metode) {
            $this->call($metode, '/'.str_replace('{obat}', $this->obatA->id, $route->uri()))->assertRedirect('/login');
            $diperiksa++;
        }
    }

    expect($diperiksa)->toBeGreaterThan(25)->and(Obat::count())->toBe(2);
});

it('membatasi unit ke obat miliknya', function () {
    $this->actingAs($this->penggunaA);

    foreach (['', '/edit', '/rekapitulasi'] as $halaman) {
        $this->get("/obat/{$this->obatA->id}$halaman")->assertOk();
        $this->get("/obat/{$this->obatB->id}$halaman")->assertForbidden();
    }

    $this->put("/obat/{$this->obatB->id}", ['nama_obat' => 'X', 'satuan' => 'tablet', 'harga_satuan' => 1])->assertForbidden();
    $this->delete("/obat/{$this->obatB->id}")->assertForbidden();
    expect($this->obatB->fresh()->nama_obat)->toBe('OBAT BETA');

    foreach (['/obat', '/obat/dashboard', '/obat/obat/analisis-obat'] as $halaman) {
        $this->get($halaman)->assertOk()->assertDontSee('OBAT BETA');
    }
});

it('menolak pemakaian dan penerimaan untuk obat unit lain', function () {
    $pakai = fn (Obat $obat) => ['obat_id' => $obat->id, 'tanggal' => '2025-03-06', 'jumlah_keluar' => 2, 'stok_awal' => 100, 'bulan' => 3, 'tahun' => 2025];

    $this->actingAs($this->penggunaA);
    $this->postJson('/obat/rekapitulasi-obat/input-harian', $pakai($this->obatB))->assertForbidden();
    $this->postJson('/obat/rekapitulasi-obat/input-harian', ['bulk' => [$pakai($this->obatA), $pakai($this->obatB)]])->assertForbidden();
    $this->postJson('/obat/obat/penerimaan/store', ['obat_id' => $this->obatB->id, 'jumlah_masuk' => 10, 'tanggal_masuk' => '2025-03-07'])->assertForbidden();

    expect(RekapitulasiObat::count())->toBe(2)->and(PenerimaanObat::count())->toBe(0);
});

it('membatasi laporan ke unit sendiri, tetapi tidak menghalangi admin', function (string $slug) {
    [$kategori] = LAPORAN[$slug];
    $laporan = fn (Unit $unit) => LaporanBulanan::where(['unit_id' => $unit->id, 'kategori_id' => $kategori])->sole();

    $this->actingAs($this->penggunaA);
    $this->get("/laporan/$slug?bulan=3&tahun=2025")->assertOk();
    $this->put("/laporan/$slug/update/{$laporan($this->unitB)->id}", ['jumlah' => 99])->assertForbidden();
    $this->put("/laporan/$slug/update/{$laporan($this->unitA)->id}", ['jumlah' => 8])->assertRedirect();
    expect($laporan($this->unitA)->jumlah)->toEqual(8)->and($laporan($this->unitB)->jumlah)->toEqual(7);

    expect(isiExcel($this->get("/laporan/$slug/export?unit_id={$this->unitB->id}")))
        ->toContain('UNIT ALFA')->not->toContain('UNIT BETA');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'admin');
    $this->get("/laporan/$slug?unit_id={$this->unitB->id}&bulan=3&tahun=2025")->assertOk();
    $this->put("/laporan/$slug/update/{$laporan($this->unitB)->id}", ['jumlah' => 9])->assertRedirect();
    expect($laporan($this->unitB)->jumlah)->toEqual(9);
})->with(array_keys(LAPORAN));

it('hanya mengizinkan admin menyetujui laporan kependudukan', function () {
    $periode = ['unit_id' => $this->unitA->id, 'bulan' => 3, 'tahun' => 2025];

    $this->actingAs($this->penggunaA)->post('/laporan/kependudukan/approve', $periode);
    expect(LaporanApproval::count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'admin')->post('/laporan/kependudukan/approve', $periode);
    expect(LaporanApproval::count())->toBe(1);
});

it('membatasi export rekap dan analisis per unit', function () {
    $rekap = '/dashboard/export-rekap?bulan=3&tahun=2025';

    $this->actingAs($this->penggunaA);
    expect(isiExcel($this->get($rekap)))->toContain('PEKERJA ALFA')->not->toContain('PEKERJA BETA')
        ->and(isiExcel($this->get('/obat/obat/analisis-obat/export')))->toContain('OBAT ALFA')->not->toContain('OBAT BETA')
        ->and(isiExcel($this->get('/obat/export?start_date=2025-03-01&end_date=2025-03-31')))->toContain('OBAT ALFA')->not->toContain('OBAT BETA');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'admin');
    expect(isiExcel($this->get($rekap)))->toContain('PEKERJA ALFA')->toContain('PEKERJA BETA')
        ->and(isiExcel($this->get('/admin/obat/obat/analisis-obat/export')))->toContain('OBAT ALFA')->toContain('OBAT BETA');
});

it('menolak export untuk akun tanpa unit', function (string $url) {
    $this->actingAs(User::factory()->create(['unit_id' => null]))->get($url)->assertForbidden();
})->with([
    '/dashboard/export-rekap?bulan=3&tahun=2025',
    '/obat/obat/analisis-obat/export',
    '/obat/export?start_date=2025-03-01&end_date=2025-03-31',
    '/laporan/penyakit/export',
]);

it('menyimpan data kategori khusus atas nama unit sendiri', function () {
    $this->actingAs($this->penggunaA)->post('/laporan/kategori-khusus/store', [
        'subkategori_id' => 83, 'nama' => 'PEKERJA GAMA', 'status' => 'Tetap', 'bulan' => 3, 'tahun' => 2025, 'unit_id' => $this->unitB->id,
    ])->assertSessionHas('success');

    expect(InputManual::where('nama', 'PEKERJA GAMA')->sole()->unit_id)->toBe($this->unitA->id);
});
