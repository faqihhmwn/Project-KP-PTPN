<?php

use App\Models\Admin;
use App\Models\Obat;
use App\Models\Unit;
use App\Services\StokObatService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/*
 * AMOXICILLIN: stok awal 100, dipakai 30 di Maret, masuk 50 pada 10 April,
 * dipakai 5 (2 April) dan 7 (12 April). Harga naik dari 1.000 ke 2.000 pada bulan April.
 */

beforeEach(function () {
    Carbon::setTestNow('2025-04-20 09:00:00');

    $this->unit = Unit::create(['nama' => 'UNIT ALFA']);
    $this->pengguna = penggunaUnit($this->unit);
    $this->admin = Admin::factory()->create();
    $this->stok = app(StokObatService::class);

    $buat = fn (string $nama, array $isian = []) => $this->stok->buatObat(
        $isian + ['nama_obat' => $nama, 'jenis_obat' => 'KAPSUL', 'satuan' => 'tablet', 'harga_satuan' => 1000, 'stok_awal' => 100],
        $this->unit->id
    );
    $this->pakai = fn (Obat $obat, string $tanggal, int $jumlah) => $this->stok->catatPemakaian([['obat_id' => $obat->id, 'tanggal' => $tanggal, 'jumlah_keluar' => $jumlah]]);

    $this->obat = $buat('AMOXICILLIN', ['expired_date' => '2026-01-31']);
    ($this->pakai)($this->obat, '2025-03-15', 30);
    $this->obat->update(['harga_satuan' => 2000]);
    ($this->pakai)($this->obat, '2025-04-01', 0);
    $this->stok->catatPenerimaan($this->obat->id, '2025-04-10', 50);
    ($this->pakai)($this->obat, '2025-04-02', 5);
    ($this->pakai)($this->obat, '2025-04-12', 7);

    $this->kosong = $buat('ZINC', ['jenis_obat' => null, 'stok_awal' => 8]);
    ($this->pakai)($this->kosong, '2025-04-01', 0);

    $this->masuk = fn (string $peran) => $peran === 'admin' ? $this->actingAs($this->admin, 'admin') : $this->actingAs($this->pengguna, 'web');
});

dataset('peran', ['unit' => ['unit', '/obat'], 'admin' => ['admin', '/admin/obat']]);

it('menghitung stok dan biaya di halaman rekapitulasi', function (string $peran, string $awalan) {
    ($this->masuk)($peran);
    $dom = new DOMDocument;
    @$dom->loadHTML($this->get("$awalan/rekapitulasi/bulanan?unit_id={$this->unit->id}&bulan=4&tahun=2025")->assertOk()->getContent());
    $xpath = new DOMXPath($dom);
    $baris = "//tr[@data-obat-row='{$this->obat->id}']";
    $teks = fn (string $jalur) => trim(preg_replace('/\s+/', ' ', $xpath->query($jalur)->item(0)->textContent));
    $input = fn (string $tanggal, string $atribut) => $xpath->query("$baris//input[@data-tanggal='$tanggal']")->item(0)->getAttribute($atribut);

    expect($xpath->query('//tr[@data-obat-row]')->length)->toBe(2)
        ->and($xpath->query("$baris//input[@class='daily-input']")->length)->toBe(30)
        ->and($xpath->query($baris)->item(0)->getAttribute('data-stok-awal'))->toBe('70')
        ->and($teks("$baris/td[2]"))->toBe('UNIT ALFA')
        ->and($teks("$baris/td[5]"))->toBe('Rp 2.000')
        ->and($teks("$baris/td[7]"))->toBe('April')
        ->and($teks("$baris/td[@class='sisa-stok']"))->toBe('108')
        ->and($teks("$baris/td[@class='total-biaya']"))->toBe('Rp 24.000')
        ->and($input('2025-04-12', 'value'))->toBe('7')
        ->and($input('2025-04-10', 'value'))->toBe('0')
        ->and($input('2025-04-10', 'data-jumlah-masuk'))->toBe('50')
        ->and($teks("$baris//small"))->toBe('+50');

    // Maret tetap memakai harga saat obat dipakai
    $this->get("$awalan/rekapitulasi/bulanan?unit_id={$this->unit->id}&bulan=3&tahun=2025")
        ->assertSee('Rp 1.000')->assertSee('30.000')->assertSee('data-stok-awal="100"', false);
})->with('peran');

it('menampilkan sisa stok di daftar obat', function (string $peran, string $awalan) {
    ($this->masuk)($peran);

    $this->get("$awalan?unit_id={$this->unit->id}")->assertOk()->assertSeeInOrder(['AMOXICILLIN', '31/01/2026', 'Rp2.000', '100', '108', 'ZINC', '8']);
    $this->get("$awalan?unit_id={$this->unit->id}&search=zin")->assertSee('ZINC')->assertDontSee('AMOXICILLIN');
})->with('peran');

it('merinci pemakaian satu obat', function (string $peran, string $awalan) {
    ($this->masuk)($peran);

    $this->get("$awalan/{$this->obat->id}")->assertOk()
        ->assertSeeInOrder(['Detail Obat: AMOXICILLIN', 'UNIT ALFA', '12', '24.000', '30', '30.000']);
    $this->get("$awalan/{$this->obat->id}/rekapitulasi?bulan=4&tahun=2025")->assertOk()
        ->assertSeeInOrder(['April 2025', '12', 'Rp 24.000', '5 tablet', 'Rp 10.000', '7 tablet', 'Rp 14.000']);
})->with('peran');

it('mengekspor satu bulan', function (string $peran, string $url) {
    $terpakai = $this->stok->buatObat(['nama_obat' => 'HAPUS TERPAKAI', 'satuan' => 'tablet', 'harga_satuan' => 1, 'stok_awal' => 9], $this->unit->id);
    ($this->pakai)($terpakai, '2025-04-01', 0);
    ($this->pakai)($terpakai, '2025-04-03', 4);
    $terpakai->delete();
    $this->kosong->delete();

    ($this->masuk)($peran);
    $respons = $this->get("$url?unit_id={$this->unit->id}&start_date=2025-04-01&end_date=2025-04-30")->assertOk();
    $lembar = IOFactory::load($respons->baseResponse->getFile()->getPathname())->getActiveSheet();
    $baris = $lembar->rangeToArray('A3:BU4', 0, true, false);

    expect($lembar->getTitle())->toBe('Rekap April 2025')
        ->and($lembar->calculateWorksheetDimension())->toBe('A1:BU4') // 9 kolom tetap + 30 hari x 2 + 4 total
        ->and(array_slice($baris[0], 0, 9))->toEqual([1, 'AMOXICILLIN', 'KAPSUL', 2000, 'tablet', 'UNIT ALFA', '31/01/2026', '-', 70])
        ->and($lembar->getCell('L3')->getValue())->toEqual(5)  // keluar tanggal 2
        ->and($lembar->getCell('AC3')->getValue())->toEqual(50) // masuk tanggal 10
        ->and($lembar->getCell('AF3')->getValue())->toEqual(7)  // keluar tanggal 12
        ->and(array_slice($baris[0], -4))->toEqual([12, 50, 108, 24000])
        // Obat terhapus hanya dilaporkan bila pernah dipakai
        ->and($baris[1][1])->toBe('HAPUS TERPAKAI')->and(array_slice($baris[1], -4))->toEqual([4, 0, 5, 4]);
})->with(['unit' => ['unit', '/obat/export'], 'admin' => ['admin', '/admin/obat/obat/export']]);

it('menulis stok nol sebagai 0 dan mengosongkan hari tanpa transaksi di export', function () {
    ($this->pakai)($this->kosong, '2025-04-05', 8); // ZINC habis
    $this->stok->buatObat(['nama_obat' => 'STOK NOL', 'satuan' => 'tablet', 'harga_satuan' => 500, 'stok_awal' => 0], $this->unit->id);
    ($this->pakai)(Obat::where('nama_obat', 'STOK NOL')->sole(), '2025-04-01', 0);
    ($this->masuk)('unit');
    $lembar = fn (string $url) => IOFactory::load($this->get($url)->assertOk()->baseResponse->getFile()->getPathname())->getActiveSheet();

    $rekap = $lembar('/obat/export?start_date=2025-04-01&end_date=2025-04-30')->rangeToArray('A3:BU5');
    // Isi sel dibandingkan sebagai teks yang tampil, supaya 0 tidak tertukar dengan kosong. Kolom harian mulai indeks 9: keluar lalu masuk untuk setiap tanggal
    $harian = fn (array $baris) => array_filter(array_slice($baris, 9, 60), fn ($nilai) => $nilai !== null);
    expect(array_column($rekap, 1))->toBe(['AMOXICILLIN', 'ZINC', 'STOK NOL'])
        ->and($harian($rekap[0]))->toBe([2 => '5', 19 => '50', 22 => '7'])
        ->and($harian($rekap[1]))->toBe([8 => '8'])
        ->and($harian($rekap[2]))->toBe([])
        ->and($rekap[1][8])->toBe('8')
        ->and(array_slice($rekap[1], -4))->toBe(['8', '0', '0', '8000'])
        ->and($rekap[2][8])->toBe('0')
        ->and(array_slice($rekap[2], -4))->toBe(['0', '0', '0', '0']);

    // Kolom D-G: stok awal, jumlah masuk, jumlah keluar, sisa stok
    $analisis = $lembar('/obat/obat/analisis-obat/export?obat=zinc&start_date=2025-04-01&end_date=2025-04-30')->rangeToArray('D2:G3');
    expect(array_map(fn ($baris) => [$baris[0], $baris[2], $baris[3]], $analisis))->toBe([['8', '0', '8'], ['8', '8', '0']]);
});

it('menolak rentang export yang tidak valid', function (string $peran, string $url) {
    ($this->masuk)($peran);
    $minta = fn (string $mulai, string $selesai) => $this->get("$url?unit_id={$this->unit->id}&start_date=$mulai&end_date=$selesai");

    $minta('2025-04-30', '2025-04-01')->assertSessionHasErrors('end_date');
    $minta('2025-01-01', '2025-06-30')->assertSessionHas('error');
})->with(['unit' => ['unit', '/obat/export'], 'admin' => ['admin', '/admin/obat/obat/export']]);

it('menyaring analisis obat dan exportnya', function (string $peran, string $awalan) {
    ($this->masuk)($peran);
    $saring = '?obat=amox&jenis=kap&start_date=2025-03-31&end_date=2025-04-30';

    $this->get("$awalan/obat/analisis-obat")->assertOk()->assertSee('AMOXICILLIN')->assertSee('ZINC');
    $this->get("$awalan/obat/analisis-obat$saring")->assertOk()->assertSee('AMOXICILLIN')->assertDontSee('ZINC');

    $isi = explode("\n", isiExcel($this->get("$awalan/obat/analisis-obat/export$saring")->assertDownload('analisis-obat.xlsx')));
    expect($isi)->toHaveCount(4)
        ->and($isi[0])->toBe('Tanggal|Nama Obat|Jenis Obat|Stok Awal|Jumlah Masuk|Jumlah Keluar|Sisa Stok|Unit')
        ->and($isi[2])->toStartWith('02-04-2025|AMOXICILLIN|KAPSUL|70|')->toEndWith('|5|65|UNIT ALFA')
        ->and($isi[3])->toStartWith('12-04-2025|')->toEndWith('|7|108|UNIT ALFA');
})->with('peran');

it('menghitung biaya harian di rincian dengan harga saat obat dipakai', function () {
    ($this->masuk)('unit');

    // Harga sekarang 2.000, tetapi pemakaian Maret tercatat dengan harga 1.000
    $this->get("/obat/{$this->obat->id}/rekapitulasi?bulan=3&tahun=2025")->assertOk()
        ->assertSee('30.000')->assertDontSee('60.000');
});

it('membuat satu lembar per bulan dengan stok yang terbawa', function () {
    ($this->masuk)('unit');

    $respons = $this->get('/obat/export?start_date=2025-03-15&end_date=2025-04-20')->assertDownload('rekapitulasi-obat-Maret-2025.xlsx');
    $buku = IOFactory::load($respons->getFile()->getPathname());
    $sel = fn (string $lembar, string $alamat) => (int) $buku->getSheetByName($lembar)->getCell($alamat)->getValue();

    expect($buku->getSheetNames())->toBe(['Rekap Maret 2025', 'Rekap April 2025'])
        ->and($buku->getSheetByName('Rekap April 2025')->getFreezePane())->toBe('J3')
        // Maret 31 hari: Total Keluar di BT dan Sisa Stok di BV
        ->and($sel('Rekap Maret 2025', 'I3'))->toBe(100)
        ->and($sel('Rekap Maret 2025', 'BT3'))->toBe(30)
        ->and($sel('Rekap Maret 2025', 'BV3'))->toBe(70)
        ->and($sel('Rekap April 2025', 'I3'))->toBe(70)
        ->and($sel('Rekap April 2025', 'BT3'))->toBe(108);
});

it('tidak menambah query saat jumlah obat bertambah', function (string $url) {
    ($this->masuk)('unit');

    $hitung = function () use ($url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $hitung(); // request pertama juga memuat unit milik akun
    $sebelum = $hitung();

    foreach (range(1, 5) as $nomor) {
        $obat = $this->stok->buatObat(['nama_obat' => "OBAT $nomor", 'satuan' => 'tablet', 'harga_satuan' => 500, 'stok_awal' => 20], $this->unit->id);
        ($this->pakai)($obat, '2025-04-05', 2);
    }

    expect($hitung())->toBe($sebelum);
})->with([
    'daftar obat' => ['/obat'],
    'halaman rekapitulasi' => ['/obat/rekapitulasi/bulanan?bulan=4&tahun=2025'],
    'export obat' => ['/obat/export?start_date=2025-04-01&end_date=2025-04-30'],
    'analisis obat' => ['/obat/obat/analisis-obat'],
    'export analisis' => ['/obat/obat/analisis-obat/export'],
]);
