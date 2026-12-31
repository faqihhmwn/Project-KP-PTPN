<?php

use App\Enums\JenisLaporan;
use App\Models\Admin;
use App\Models\LaporanApproval;
use App\Models\LaporanBulanan;
use App\Models\SubKategori;
use App\Models\Unit;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\SubKategoriSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

/*
 * Perilaku yang sama untuk ke-15 laporan standar. Data contoh memakai bulan April (4);
 * nama bulan yang berbeda ejaan diuji terpisah.
 */

beforeEach(function () {
    $this->seed([KategoriSeeder::class, SubKategoriSeeder::class]);

    $this->unitA = Unit::create(['nama' => 'UNIT ALFA']);
    $this->unitB = Unit::create(['nama' => 'UNIT BETA']);
    $this->pengguna = penggunaUnit($this->unitA);
    $this->admin = Admin::factory()->create();

    $this->laporan = fn (Unit $unit, int $kategori, int $subkategori, array $isian = []) => LaporanBulanan::create($isian + [
        'unit_id' => $unit->id, 'kategori_id' => $kategori, 'subkategori_id' => $subkategori, 'bulan' => 4, 'tahun' => 2025, 'jumlah' => 7,
    ]);
    $this->ajax = fn (string $url) => $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
});

it('menampilkan halaman unit', function (string $slug, int $kategori, int $subkategori, string $judul) {
    $milikA = ($this->laporan)($this->unitA, $kategori, $subkategori, ['jumlah' => 4321]);
    $milikB = ($this->laporan)($this->unitB, $kategori, $subkategori, ['jumlah' => 8765]);
    $this->actingAs($this->pengguna);

    $halaman = $this->get("/laporan/$slug")->assertOk()
        ->assertSee("Laporan $judul (Unit UNIT ALFA)")
        ->assertSee("Edit Laporan $judul")
        ->assertSee(route("laporan.$slug.store"), false)
        ->assertSee(route("laporan.$slug.update", $milikA->id), false)
        ->assertSee(route("laporan.$slug.export"), false)
        ->assertSee('<td>4321</td>', false)->assertSee('<td>April</td>', false)
        ->assertDontSee('8765')->assertDontSee('UNIT BETA')
        ->assertDontSee(route("laporan.$slug.update", $milikB->id), false);

    // Form meminta semua subkategori milik laporan ini, dan hanya itu
    preg_match_all('/name="jumlah\[(\d+)\]"/', $halaman->getContent(), $isian);
    expect(array_map(intval(...), $isian[1]))->toBe(SubKategori::where('kategori_id', $kategori)->pluck('id')->all());

    // Judul kolom khusus hanya untuk klaim asuransi
    $kolom = $slug === 'klaim-asuransi' ? ['<th>Status Klaim</th>', '<th>Jumlah Kasus</th>'] : ['<th>Subkategori</th>', '<th>Jumlah</th>'];
    $halaman->assertSeeInOrder([...$kolom, ...$kolom], false);
})->with(semuaLaporan());

it('menampilkan halaman admin', function (string $slug, int $kategori, int $subkategori, string $judul) {
    ($this->laporan)($this->unitA, $kategori, $subkategori, ['jumlah' => 4321]);
    $milikB = ($this->laporan)($this->unitB, $kategori, $subkategori, ['jumlah' => 8765]);
    $this->actingAs($this->admin, 'admin');

    $this->get("/laporan/$slug")->assertOk()
        ->assertSee("Laporan $judul (Admin)")
        ->assertSee("Edit Laporan $judul")
        ->assertSee('id="unit_id_input"', false)
        ->assertSee(route("laporan.$slug.update", $milikB->id), false)
        ->assertSee('<td>4321</td>', false)->assertSee('<td>8765</td>', false);

    $this->get("/laporan/$slug?unit_id={$this->unitB->id}")->assertOk()
        ->assertDontSee('<td>4321</td>', false)->assertSee('<td>8765</td>', false);
})->with(semuaLaporan());

it('menyaring, mengurutkan, dan membagi halaman lewat AJAX', function (string $slug, int $kategori, int $subkategori) {
    foreach ([[2024, 11], [2025, 2], [2025, 10], [2025, 4]] as $i => [$tahun, $bulan]) {
        ($this->laporan)($this->unitA, $kategori, $subkategori, ['tahun' => $tahun, 'bulan' => $bulan, 'jumlah' => 9001 + $i]);
    }
    $this->actingAs($this->pengguna);

    // Terbaru dulu, dan bulan 10 dianggap sesudah bulan 4 walau kolomnya teks
    ($this->ajax)("/laporan/$slug")
        ->assertDontSee('<html', false)->assertDontSee('filter-form')
        ->assertSeeInOrder(['<td>9003</td>', '<td>9004</td>', '<td>9002</td>', '<td>9001</td>'], false);

    ($this->ajax)("/laporan/$slug?bulan=4&tahun=2025&subkategori_id=$subkategori")
        ->assertSee('<td>9004</td>', false)->assertDontSee('<td>9003</td>', false)->assertDontSee('<td>9001</td>', false);
    ($this->ajax)("/laporan/$slug?subkategori_id=999")->assertSee('Belum ada data.');

    foreach (range(2020, 2023) as $tahun) {
        foreach ([1, 2] as $bulan) {
            ($this->laporan)($this->unitA, $kategori, $subkategori, ['tahun' => $tahun, 'bulan' => $bulan]);
        }
    }
    ($this->ajax)("/laporan/$slug?subkategori_id=$subkategori&page=2")
        ->assertSee('<td>11</td>', false)->assertDontSee('<td>10</td>', false)
        ->assertSee("subkategori_id=$subkategori&amp;page=1", false);

    $this->actingAs($this->admin, 'admin');
    ($this->ajax)("/laporan/$slug?unit_id={$this->unitB->id}")->assertDontSee('<html', false)->assertSee('Belum ada data.');
})->with(semuaLaporan());

it('menutup tombol ubah untuk periode yang sudah disetujui', function (string $slug, int $kategori, int $subkategori) {
    $terkunci = ($this->laporan)($this->unitA, $kategori, $subkategori);
    $terbuka = ($this->laporan)($this->unitA, $kategori, $subkategori, ['bulan' => 5]);
    LaporanApproval::create(['unit_id' => $this->unitA->id, 'kategori_id' => $kategori, 'bulan' => 4, 'tahun' => 2025, 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    foreach ([[$this->pengguna, 'web'], [$this->admin, 'admin']] as [$akun, $guard]) {
        $this->app['auth']->forgetGuards();
        $this->actingAs($akun, $guard)->get("/laporan/$slug")->assertOk()
            ->assertSee('Disetujui')->assertSee('Menunggu')
            ->assertSee("editModal{$terbuka->id}")->assertDontSee("editModal{$terkunci->id}");
    }
})->with(semuaLaporan());

it('mengekspor laporan', function (string $slug, int $kategori, int $subkategori) {
    $nama = SubKategori::find($subkategori)->nama;
    ($this->laporan)($this->unitA, $kategori, $subkategori);
    ($this->laporan)($this->unitB, $kategori, $subkategori, ['jumlah' => 8]);
    ($this->laporan)($this->unitA, $kategori, $subkategori, ['tahun' => 2024, 'jumlah' => 9]);
    ($this->laporan)($this->unitA, $kategori === 1 ? 2 : 1, $subkategori, ['jumlah' => 99]);

    $this->actingAs($this->admin, 'admin');
    $respons = $this->get("/laporan/$slug/export?tahun=2025")->assertOk();
    $berkas = $slug === 'absensi-dokter-honorer' ? 'absensi_dokter_honor' : str_replace('-', '_', $slug);
    expect($respons->headers->get('content-disposition'))->toMatch("/laporan_{$berkas}_\d{4}-\d\d-\d\d_\d\d-\d\d-\d\d\.xlsx/");

    $lembar = IOFactory::load($respons->baseResponse->getFile()->getPathname())->getActiveSheet();
    $judulKolom = ['penyakit' => 'Subkategori (Penyakit)', 'opname' => 'Subkategori (Opname)'][$slug] ?? 'Subkategori';
    $isi = $lembar->toArray();
    expect($isi[0])->toBe(['No', 'Unit', $judulKolom, 'Jumlah', 'Bulan', 'Tahun'])
        ->and(array_map(fn ($baris) => array_slice($baris, 1), array_slice($isi, 1)))->toEqual([
            ['UNIT ALFA', $nama, 7, 'April', 2025],
            ['UNIT BETA', $nama, 8, 'April', 2025],
        ])
        ->and($lembar->getStyle('A1')->getFont()->getBold())->toBeTrue()
        ->and($lembar->getStyle('F3')->getBorders()->getBottom()->getBorderStyle())->toBe('thin');

    // Unit selalu mendapat datanya sendiri, apa pun unit yang diminta
    $this->app['auth']->forgetGuards();
    $this->actingAs($this->pengguna, 'web');
    $isi = isiExcel($this->get("/laporan/$slug/export?unit_id={$this->unitB->id}"));
    expect($isi)->toContain('UNIT ALFA')->not->toContain('UNIT BETA')->and(substr_count($isi, "\n"))->toBe(2);
})->with(semuaLaporan());

it('menulis jumlah nol sebagai 0 di export', function () {
    ($this->laporan)($this->unitA, 2, 9, ['jumlah' => 0]);
    $this->actingAs($this->admin, 'admin');

    $berkas = $this->get('/laporan/penyakit/export')->assertOk()->baseResponse->getFile()->getPathname();
    expect(IOFactory::load($berkas)->getActiveSheet()->getCell('D2')->getValue())->toBe(0);
});

it('hanya menyediakan penghapusan untuk kependudukan, khusus admin', function () {
    $laporan = ($this->laporan)($this->unitA, 1, 1);
    $opname = ($this->laporan)($this->unitA, 3, 25);

    $this->actingAs($this->pengguna)->delete("/laporan/kependudukan/destroy/{$laporan->id}")->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->actingAs($this->admin, 'admin');
    $this->delete("/laporan/kependudukan/destroy/{$opname->id}")->assertNotFound();
    $this->delete("/laporan/kependudukan/destroy/{$laporan->id}")->assertSessionHas('success');
    $this->delete("/laporan/opname/destroy/{$opname->id}")->assertNotFound();

    expect(LaporanBulanan::pluck('id')->all())->toBe([$opname->id]);
});

it('menulis nama bulan dalam Bahasa Indonesia dan menomori setiap export dari 1', function () {
    ($this->laporan)($this->unitA, 2, 9, ['bulan' => 3]);
    $this->actingAs($this->admin, 'admin');

    $this->get('/laporan/penyakit')->assertSee('<td>Maret</td>', false)->assertDontSee('March');

    foreach (range(1, 2) as $kali) {
        expect(isiExcel($this->get('/laporan/penyakit/export')))->toContain("\n1|UNIT ALFA|")->toContain('|Maret|');
    }
});

it('memetakan setiap jenis laporan ke slug, judul, dan controller-nya', function () {
    $standar = array_filter(JenisLaporan::cases(), fn ($jenis) => $jenis !== JenisLaporan::KategoriKhusus);

    expect(array_map(fn ($jenis) => [$jenis->slug(), $jenis->value, $jenis->judul()], $standar))
        ->toBe(array_map(fn ($slug) => [$slug, LAPORAN[$slug][0], LAPORAN[$slug][2]], array_keys(LAPORAN)))
        ->and(JenisLaporan::KategoriKhusus->value)->toBe(21)
        ->and(JenisLaporan::KategoriKhusus->slug())->toBe('kategori-khusus');

    foreach (JenisLaporan::cases() as $jenis) {
        expect($jenis->controller()::JENIS)->toBe($jenis);
    }
});
