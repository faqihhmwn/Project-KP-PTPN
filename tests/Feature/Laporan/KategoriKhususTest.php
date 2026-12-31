<?php

use App\Models\Admin;
use App\Models\InputManual;
use App\Models\LaporanBulanan;
use App\Models\Unit;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\SubKategoriSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->seed([KategoriSeeder::class, SubKategoriSeeder::class]);

    $this->unitA = Unit::create(['nama' => 'UNIT ALFA']);
    $this->unitB = Unit::create(['nama' => 'UNIT BETA']);
    $this->pengguna = penggunaUnit($this->unitA);
    $this->admin = Admin::factory()->create();

    $this->catat = fn (Unit $unit, int $subkategori, array $isian = []) => InputManual::create($isian + [
        'unit_id' => $unit->id, 'subkategori_id' => $subkategori, 'nama' => 'PEKERJA', 'status' => 'PKWT', 'bulan' => 3, 'tahun' => 2025,
    ]);
    $this->masuk = fn (string $peran) => $peran === 'admin' ? $this->actingAs($this->admin, 'admin') : $this->actingAs($this->pengguna, 'web');
});

it('mengubah data menjadi pekerja disabilitas lewat modal edit', function (string $peran) {
    $data = ($this->catat)($this->unitA, 83);
    $isian = ['unit_id' => $this->unitA->id, 'subkategori_id' => 82, 'nama' => 'PEKERJA', 'status' => 'PKWT', 'bulan' => 3, 'tahun' => 2025, 'keterangan' => 'Kursi roda'];
    $url = "/laporan/kategori-khusus/update/{$data->id}";
    ($this->masuk)($peran);

    $this->put($url, $isian)->assertSessionHasErrors('jenis_disabilitas');
    expect($data->fresh()->subkategori_id)->toBe(83);

    $this->put($url, $isian + ['jenis_disabilitas' => 'Fisik'])->assertSessionHasNoErrors()->assertSessionHas('success');
    expect($data->fresh()->only('subkategori_id', 'jenis_disabilitas', 'keterangan'))
        ->toBe(['subkategori_id' => 82, 'jenis_disabilitas' => 'Fisik', 'keterangan' => 'Kursi roda']);

    // Kembali ke subkategori lain: jenis disabilitas ikut dikosongkan
    $this->put($url, ['subkategori_id' => 84, 'jenis_disabilitas' => 'Fisik'] + $isian)->assertSessionHas('success');
    expect($data->fresh()->jenis_disabilitas)->toBeNull();
})->with(['unit', 'admin']);

it('menyediakan kelas yang dicari skrip di modal edit', function (string $peran) {
    $data = ($this->catat)($this->unitA, 83);
    ($this->masuk)($peran);

    $dom = new DOMDocument;
    @$dom->loadHTML($this->get('/laporan/kategori-khusus')->assertOk()->getContent());
    $xpath = new DOMXPath($dom);
    $jumlah = fn (string $elemen) => $xpath->query("//div[@id='editModal{$data->id}']//$elemen")->length;

    expect($jumlah("select[contains(@class, 'edit-subkategori') and @data-id='{$data->id}']"))->toBe(1)
        ->and($jumlah("div[contains(@class, 'jenis-disabilitas-group-{$data->id}')]"))->toBe(1)
        ->and($jumlah("select[@name='jenis_disabilitas' and contains(@class, 'jenis-disabilitas-input-{$data->id}')]"))->toBe(1)
        ->and($jumlah("div[contains(@class, 'keterangan-group-{$data->id}')]"))->toBe(1);
})->with(['unit', 'admin']);

it('menghitung kategori khusus di rekap sama dengan dashboard', function (string $peran, array $harapan, int $totalDashboard) {
    ($this->catat)($this->unitA, 82, ['nama' => 'ANI', 'jenis_disabilitas' => 'Fisik']);
    ($this->catat)($this->unitA, 82, ['nama' => 'BUDI', 'jenis_disabilitas' => 'Mental']);
    ($this->catat)($this->unitA, 83, ['nama' => 'CICI']);
    ($this->catat)($this->unitB, 82, ['nama' => 'DODI', 'jenis_disabilitas' => 'Fisik']);
    ($this->catat)($this->unitB, 85, ['nama' => 'EKO']);
    // Periode lain tidak ikut dihitung
    ($this->catat)($this->unitA, 82, ['bulan' => 4]);
    ($this->catat)($this->unitA, 82, ['tahun' => 2024]);
    LaporanBulanan::create(['unit_id' => $this->unitA->id, 'kategori_id' => 1, 'subkategori_id' => 1, 'bulan' => 3, 'tahun' => 2025, 'jumlah' => 7]);
    ($this->masuk)($peran);

    $berkas = $this->get('/dashboard/export-rekap?bulan=3&tahun=2025')->assertOk()->baseResponse->getFile()->getPathname();
    $isi = IOFactory::load($berkas)->getActiveSheet()->toArray(null, true, false);
    // Judul blok, lalu empat subkategori dan barisan TOTAL. Sel kosong dan nol dianggap sama
    $blok = fn (string $judul, int $panjang) => array_map(
        fn ($baris) => array_map(fn ($nilai) => $nilai ?? 0, $baris),
        array_slice($isi, array_search($judul, array_column($isi, 0), true) + 1, $panjang)
    );

    expect($blok('Kat. KATEGORI KHUSUS', 5))->toEqual($harapan)
        // Blok lain tetap dibaca dari laporan_bulanan
        ->and(array_slice($blok('Kat. KEPENDUDUKAN', 1)[0], 1))->toEqual($peran === 'admin' ? [7, 0, 7] : [7, 7]);

    $khusus = collect($this->get('/dashboard?bulan=3&tahun=2025')->assertOk()->viewData('ringkasan'))->firstWhere('nama', 'KATEGORI KHUSUS');
    expect($khusus['total'])->toBe($totalDashboard)
        ->and($khusus['subkategori']->pluck('total')->all())->toEqual(array_map(fn ($baris) => $baris[array_key_last($baris)] === '-' ? 0 : $baris[array_key_last($baris)], array_slice($harapan, 0, 4)));
})->with([
    'admin' => ['admin', [
        ['PEKERJA DISABILITAS', 2, 1, 3],
        ['CUTI HAMIL', 1, 0, 1],
        ['CUTI MELAHIRKAN', 0, 0, '-'],
        ['CUTI KARYAWAN KARENA ISTRI MELAHIRKAN', 0, 1, 1],
        ['TOTAL', 3, 2, 5],
    ], 5],
    'unit' => ['unit', [
        ['PEKERJA DISABILITAS', 2, 2],
        ['CUTI HAMIL', 1, 1],
        ['CUTI MELAHIRKAN', 0, '-'],
        ['CUTI KARYAWAN KARENA ISTRI MELAHIRKAN', 0, '-'],
        ['TOTAL', 3, 3],
    ], 3],
]);
