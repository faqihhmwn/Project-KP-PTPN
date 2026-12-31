<?php

use App\Models\Admin;
use App\Models\Obat;
use App\Models\PenerimaanObat;
use App\Models\RekapitulasiObat;
use App\Models\RiwayatStokObat;

beforeEach(function () {
    $this->pengguna = penggunaUnit();
    $this->admin = Admin::factory()->create();
    $this->obat = Obat::factory()->create(['unit_id' => $this->pengguna->unit_id, 'harga_satuan' => 1500.50]);
    $this->actingAs($this->pengguna, 'web');

    $this->pakai = fn (string $tanggal, int $jumlah, array $lain = []) => $this->postJson(
        '/obat/rekapitulasi-obat/input-harian', ['obat_id' => $this->obat->id, 'tanggal' => $tanggal, 'jumlah_keluar' => $jumlah] + $lain
    );
    $this->terima = fn (string $tanggal, int $jumlah) => $this->postJson(
        '/obat/obat/penerimaan/store', ['obat_id' => $this->obat->id, 'tanggal_masuk' => $tanggal, 'jumlah_masuk' => $jumlah]
    );
    $this->baris = fn (string $tanggal) => RekapitulasiObat::whereDate('tanggal', $tanggal)->sole();
    $this->kunci = fn (int $bulan, string $aksi = 'validasi-global') => $this->post("/admin/obat/rekapitulasi-obat/$aksi", ['bulan' => $bulan, 'tahun' => 2025]);
    $this->sebagaiAdmin = function () {
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'admin');
    };
});

it('menghitung stok dan biaya sendiri, bukan memakai angka dari browser', function () {
    ($this->pakai)('2025-03-05', 10, ['stok_awal' => 9999, 'sisa_stok' => 9999, 'total_biaya' => 1, 'harga_satuan' => 1, 'unit_id' => $this->pengguna->unit_id])->assertOk();

    $baris = ($this->baris)('2025-03-05');
    expect($baris->stok_awal)->toBe(100)->and($baris->sisa_stok)->toBe(90)
        ->and((float) $baris->harga_satuan)->toBe(1500.5)->and((float) $baris->total_biaya)->toBe(15005.0)
        ->and($this->obat->fresh()->stok_sisa)->toBe(90);
});

it('menolak pemakaian yang melebihi stok awal ditambah penerimaan', function () {
    ($this->pakai)('2025-03-05', 101)->assertStatus(422)->assertJsonPath('errors.stok.0', "Stok {$this->obat->nama_obat} tidak mencukupi pada 5 Maret 2025 (kurang 1 tablet).");
    expect(RekapitulasiObat::count())->toBe(0);

    // Stok yang baru datang tanggal 10 belum bisa dipakai tanggal 5
    ($this->terima)('2025-03-10', 50)->assertOk();
    ($this->pakai)('2025-03-05', 101)->assertStatus(422);
    ($this->pakai)('2025-03-10', 150)->assertOk();
    expect($this->obat->fresh()->stok_sisa)->toBe(0);
});

it('menolak perubahan mundur yang membuat bulan berikutnya negatif', function () {
    ($this->pakai)('2025-03-05', 10)->assertOk();
    ($this->pakai)('2025-04-05', 85)->assertOk();
    expect(($this->baris)('2025-04-05')->stok_awal)->toBe(90);

    ($this->pakai)('2025-03-05', 16)->assertStatus(422);
    expect(($this->baris)('2025-03-05')->jumlah_keluar)->toBe(10);

    // Perubahan yang masih cukup ikut memperbarui stok bulan berikutnya
    ($this->pakai)('2025-03-05', 15)->assertOk();
    expect(($this->baris)('2025-04-05'))->stok_awal->toBe(85)->sisa_stok->toBe(0);
});

it('mengizinkan koreksi yang memperbaiki stok lama yang sudah minus', function () {
    RekapitulasiObat::create(['obat_id' => $this->obat->id, 'unit_id' => $this->obat->unit_id, 'tanggal' => '2025-03-05', 'bulan' => 3, 'tahun' => 2025, 'jumlah_keluar' => 150]);

    ($this->pakai)('2025-03-05', 151)->assertStatus(422);
    ($this->pakai)('2025-03-05', 120)->assertOk();
    expect(($this->baris)('2025-03-05')->sisa_stok)->toBe(-20);
});

it('membatalkan seluruh kiriman jika satu baris ditolak', function () {
    $lain = Obat::factory()->create(['unit_id' => $this->pengguna->unit_id]);
    $baris = fn ($obat, $jumlah) => ['obat_id' => $obat->id, 'tanggal' => '2025-03-05', 'jumlah_keluar' => $jumlah];

    $this->postJson('/obat/rekapitulasi-obat/input-harian', ['bulk' => [$baris($this->obat, 5), $baris($lain, 500)]])->assertStatus(422);
    expect(RekapitulasiObat::count())->toBe(0)->and($this->obat->fresh()->stok_sisa)->toBe(100);
});

it('menolak isian yang tidak valid', function (array $isian) {
    $this->postJson('/obat/rekapitulasi-obat/input-harian', $isian + ['obat_id' => $this->obat->id, 'tanggal' => '2025-03-05', 'jumlah_keluar' => 1])->assertStatus(422);
    expect(RekapitulasiObat::count())->toBe(0);
})->with([[['jumlah_keluar' => -1]], [['jumlah_keluar' => 1.5]], [['tanggal' => '05-03-2025']], [['tanggal' => '2025-02-30']], [['bulk' => 'x']], [['bulk' => []]]]);

it('menambah jumlah pada penerimaan kedua di tanggal yang sama', function () {
    ($this->terima)('2025-03-07', 10)->assertOk();
    ($this->terima)('2025-03-07', 5)->assertOk()->assertJsonPath('message', 'Penerimaan obat berhasil disimpan. Total masuk di tanggal ini: 15.');

    expect(PenerimaanObat::sole()->jumlah_masuk)->toEqual(15)->and($this->obat->fresh()->stok_sisa)->toBe(115);
    ($this->terima)('2025-03-07', 0)->assertStatus(422);
});

it('menolak semua perubahan stok di bulan yang divalidasi, juga dari admin', function () {
    ($this->pakai)('2025-03-05', 10)->assertOk();
    ($this->sebagaiAdmin)();
    ($this->kunci)(3)->assertSessionHas('success');

    $isian = ['obat_id' => $this->obat->id, 'unit_id' => $this->obat->unit_id];
    $this->postJson('/admin/obat/rekapitulasi-obat/input-harian', $isian + ['tanggal' => '2025-03-06', 'jumlah_keluar' => 1])->assertStatus(423);
    $this->postJson(route('admin.obat.penerimaan.store'), $isian + ['tanggal_masuk' => '2025-03-06', 'jumlah_masuk' => 1])->assertStatus(423);
    $this->get("/admin/obat/rekapitulasi/bulanan?unit_id={$this->obat->unit_id}&bulan=3&tahun=2025")->assertOk()->assertSee('readonly', false);

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->pengguna, 'web');
    ($this->pakai)('2025-03-05', 11)->assertStatus(423);
    ($this->terima)('2025-03-06', 1)->assertStatus(423);
    $this->get('/obat/rekapitulasi/bulanan?bulan=3&tahun=2025')->assertOk()->assertSee('readonly', false)->assertDontSee('localStorage');

    // Februari terbuka, tetapi perubahannya menggeser stok Maret yang sudah disahkan
    ($this->pakai)('2025-02-05', 1)->assertStatus(423);
    ($this->terima)('2025-02-05', 1)->assertStatus(423);
    // April sesudahnya tidak memengaruhi Maret
    ($this->pakai)('2025-04-05', 1)->assertOk();
    expect(RekapitulasiObat::count())->toBe(2)->and(PenerimaanObat::count())->toBe(0);

    ($this->sebagaiAdmin)();
    ($this->kunci)(3, 'batalkan-validasi-global')->assertSessionHas('success');
    $this->postJson('/admin/obat/rekapitulasi-obat/input-harian', $isian + ['tanggal' => '2025-03-06', 'jumlah_keluar' => 1])->assertOk();
});

it('mempertahankan harga saat pemakaian dicatat', function () {
    ($this->pakai)('2025-03-05', 2)->assertOk();
    $this->obat->update(['harga_satuan' => 9000]);

    ($this->pakai)('2025-03-05', 4)->assertOk();
    ($this->pakai)('2025-04-05', 1)->assertOk();

    expect((float) ($this->baris)('2025-03-05')->total_biaya)->toBe(6002.0)
        ->and((float) ($this->baris)('2025-04-05')->total_biaya)->toBe(9000.0);
    $this->get("/obat/{$this->obat->id}/rekapitulasi?bulan=3&tahun=2025")->assertOk()->assertSee('6.002');
});

it('menyimpan harga saat admin mencatat, dan melengkapi baris lama tanpa harga', function () {
    RekapitulasiObat::create(['obat_id' => $this->obat->id, 'unit_id' => $this->obat->unit_id, 'tanggal' => '2025-03-05', 'bulan' => 3, 'tahun' => 2025, 'jumlah_keluar' => 2]);
    ($this->sebagaiAdmin)();

    $this->postJson('/admin/obat/rekapitulasi-obat/input-harian', ['unit_id' => $this->obat->unit_id, 'bulk' => [
        ['obat_id' => $this->obat->id, 'tanggal' => '2025-03-05', 'jumlah_keluar' => 2],
        ['obat_id' => $this->obat->id, 'tanggal' => '2025-03-06', 'jumlah_keluar' => 4],
    ]])->assertOk();

    expect((float) ($this->baris)('2025-03-05')->total_biaya)->toBe(3001.0)
        ->and((float) ($this->baris)('2025-03-06')->total_biaya)->toBe(6002.0);
});

it('mencatat setiap perubahan stok beserta pelakunya', function () {
    ($this->pakai)('2025-03-05', 10)->assertOk();
    ($this->pakai)('2025-03-05', 10)->assertOk(); // tidak ada perubahan, tidak dicatat
    ($this->sebagaiAdmin)();
    $this->postJson(route('admin.obat.penerimaan.store'), ['obat_id' => $this->obat->id, 'tanggal_masuk' => '2025-03-06', 'jumlah_masuk' => 20])->assertOk();
    $this->postJson('/admin/obat/rekapitulasi-obat/input-harian', ['bulk' => [
        ['obat_id' => $this->obat->id, 'tanggal' => '2025-03-05', 'jumlah_keluar' => 4],
        ['obat_id' => $this->obat->id, 'tanggal' => '2025-03-07', 'jumlah_keluar' => 3],
    ]])->assertOk();

    $kolom = ['jenis', 'jumlah_sebelum', 'jumlah_sesudah', 'stok_sebelum', 'stok_sesudah', 'user_id', 'admin_id'];
    $u = $this->pengguna->id;
    $a = $this->admin->id;
    expect(RiwayatStokObat::orderBy('id')->get($kolom)->map(fn ($riwayat) => array_values($riwayat->only($kolom)))->all())->toEqual([
        [RiwayatStokObat::PEMAKAIAN, 0, 10, 100, 90, $u, null],
        [RiwayatStokObat::PENERIMAAN, 0, 20, 90, 110, null, $a],
        [RiwayatStokObat::PEMAKAIAN, 10, 4, 110, 116, null, $a],
        [RiwayatStokObat::PEMAKAIAN, 0, 3, 116, 113, null, $a],
    ])->and($this->obat->fresh()->stok_sisa)->toBe(113);
});

it('menolak obat yang bukan milik unit yang dipilih admin', function () {
    ($this->sebagaiAdmin)();

    $this->postJson('/admin/obat/rekapitulasi-obat/input-harian', [
        'unit_id' => penggunaUnit()->unit_id, 'obat_id' => $this->obat->id, 'tanggal' => '2025-03-05', 'jumlah_keluar' => 1,
    ])->assertForbidden();
    expect(RekapitulasiObat::count())->toBe(0);
});

it('mengarahkan simpan otomatis admin ke route admin', function () {
    ($this->sebagaiAdmin)();

    $this->get("/admin/obat/rekapitulasi/bulanan?unit_id={$this->obat->unit_id}&bulan=3&tahun=2025")->assertOk()
        ->assertSee('const URL_SIMPAN = '.json_encode(route('admin.obat.rekapitulasi-obat.input-harian'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), false)
        ->assertSee('const SIMPAN_OTOMATIS = true', false);
});
