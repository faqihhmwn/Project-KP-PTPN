<?php

use App\Models\Admin;
use App\Models\Obat;
use App\Models\PenerimaanObat;
use App\Models\RekapitulasiObat;

beforeEach(function () {
    $this->pengguna = penggunaUnit();
    $this->obat = Obat::factory()->create(['nama_obat' => 'PARASETAMOL', 'unit_id' => $this->pengguna->unit_id]);
    $this->rekap = fn (array $isi = []) => RekapitulasiObat::create($isi + [
        'obat_id' => $this->obat->id, 'unit_id' => $this->pengguna->unit_id, 'tanggal' => '2025-03-05',
        'bulan' => 3, 'tahun' => 2025, 'jumlah_keluar' => 5, 'harga_satuan' => 1500.50,
    ]);
});

it('menyimpan riwayat saat unit menghapus obat', function () {
    ($this->rekap)();
    $this->actingAs($this->pengguna)->delete("/obat/{$this->obat->id}")->assertRedirect('/obat')->assertSessionHas('success');

    expect(Obat::find($this->obat->id))->toBeNull()->and(RekapitulasiObat::count())->toBe(1);

    $this->get('/obat')->assertOk()->assertDontSee('PARASETAMOL');
    $this->get('/obat/obat/analisis-obat')->assertOk()->assertSee('PARASETAMOL (dihapus)');
    expect(isiExcel($this->get('/obat/obat/analisis-obat/export')))->toContain('PARASETAMOL')
        ->and(isiExcel($this->get('/obat/export?start_date=2025-03-01&end_date=2025-03-31')))->toContain('PARASETAMOL');
});

it('tidak memunculkan obat terhapus yang belum pernah dipakai di export', function () {
    ($this->rekap)(['jumlah_keluar' => 0]);
    $this->obat->delete();

    $this->actingAs($this->pengguna);
    expect(isiExcel($this->get('/obat/export?start_date=2025-03-01&end_date=2025-03-31')))->not->toContain('PARASETAMOL');
});

it('menyimpan riwayat saat admin menghapus obat', function () {
    ($this->rekap)();
    $this->actingAs(Admin::factory()->create(), 'admin')->delete("/admin/obat/{$this->obat->id}")->assertSessionHas('success');

    expect(Obat::count())->toBe(0)->and(RekapitulasiObat::count())->toBe(1);
    $this->get('/admin/obat/obat/analisis-obat')->assertOk()->assertSee('PARASETAMOL (dihapus)');
});

it('mencatat pencatat di kolom yang sesuai jenis akunnya', function () {
    $admin = Admin::factory()->create();
    $penerimaan = ['obat_id' => $this->obat->id, 'unit_id' => $this->pengguna->unit_id, 'jumlah_masuk' => 10, 'tanggal_masuk' => '2025-03-07'];
    $pemakaian = ['bulk' => [['obat_id' => $this->obat->id, 'unit_id' => $this->pengguna->unit_id, 'tanggal' => '2025-03-06', 'jumlah_keluar' => 2, 'stok_awal' => 100, 'bulan' => 3, 'tahun' => 2025]]];
    $pencatat = fn () => [PenerimaanObat::sole()->only('user_id', 'admin_id'), RekapitulasiObat::sole()->only('user_id', 'admin_id')];

    $this->actingAs($this->pengguna, 'web');
    $this->postJson('/obat/obat/penerimaan/store', $penerimaan)->assertOk();
    $this->postJson('/obat/rekapitulasi-obat/input-harian', $pemakaian)->assertOk();
    expect($pencatat())->each->toBe(['user_id' => $this->pengguna->id, 'admin_id' => null]);

    $this->app['auth']->forgetGuards();
    $this->actingAs($admin, 'admin');
    $this->postJson(route('admin.obat.penerimaan.store'), $penerimaan)->assertOk();
    // Baris yang nilainya tidak berubah tetap atas nama pencatat sebelumnya
    $pemakaian['bulk'][0]['jumlah_keluar'] = 4;
    $this->postJson(route('admin.obat.rekapitulasi-obat.input-harian'), $pemakaian)->assertOk();
    expect($pencatat())->each->toBe(['user_id' => null, 'admin_id' => $admin->id])
        ->and((float) RekapitulasiObat::sole()->total_biaya)->toBe(6002.0);
});

it('mempertahankan tanggal kedaluwarsa saat obat diedit', function () {
    $this->obat->update(['expired_date' => '2024-01-31']);
    $isian = ['nama_obat' => 'PARASETAMOL', 'satuan' => 'tablet', 'harga_satuan' => 2000];

    $this->actingAs($this->pengguna);
    $this->get("/obat/{$this->obat->id}/edit")->assertOk()->assertSee('value="2024-01-31"', false);

    $this->put("/obat/{$this->obat->id}", $isian + ['expired_date' => '2024-01-31'])->assertSessionHasNoErrors();
    expect($this->obat->fresh()->expired_date->toDateString())->toBe('2024-01-31');

    $this->put("/obat/{$this->obat->id}", $isian + ['expired_date' => '2024-02-01'])->assertSessionHasErrors('expired_date');
});

it('menghitung ulang stok sisa, dan hanya melaporkan saat dry-run', function () {
    ($this->rekap)();
    PenerimaanObat::create(['obat_id' => $this->obat->id, 'unit_id' => $this->pengguna->unit_id, 'jumlah_masuk' => 20, 'tanggal_masuk' => '2025-03-01']);

    $this->artisan('obat:fix-stock', ['--dry-run' => true])->assertSuccessful();
    expect($this->obat->fresh()->stok_sisa)->toBe(100);

    $this->artisan('obat:fix-stock')->assertSuccessful();
    expect($this->obat->fresh()->stok_sisa)->toBe(115);
});

it('membuat obat baru dari admin di semua unit', function () {
    $lain = penggunaUnit();

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->post(route('admin.obat.store'), ['nama_obat' => 'Amoxicillin', 'satuan' => 'kapsul', 'harga_satuan' => 900, 'stok_awal' => 50])
        ->assertSessionHas('success');

    expect(Obat::where('nama_obat', 'AMOXICILLIN')->pluck('unit_id')->sort()->values()->all())
        ->toBe([null, $this->pengguna->unit_id, $lain->unit_id]);
});
