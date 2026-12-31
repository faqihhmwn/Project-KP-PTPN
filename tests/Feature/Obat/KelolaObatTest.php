<?php

use App\Models\Admin;
use App\Models\Obat;
use App\Models\RekapitulasiObat;
use App\Models\RekapitulasiValidasiGlobal;
use App\Models\RiwayatStokObat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    [$this->a, $this->b] = [penggunaUnit(), penggunaUnit()];
    $this->isian = ['nama_obat' => 'Parasetamol', 'satuan' => 'tablet', 'harga_satuan' => 1000, 'stok_awal' => 10];
    $this->obat = fn ($pengguna, array $isi = []) => Obat::factory()->create($isi + ['nama_obat' => 'PARASETAMOL', 'unit_id' => $pengguna->unit_id]);
});

it('hanya mengubah obat yang dipilih admin', function () {
    [$dipilih, $lain] = [($this->obat)($this->a), ($this->obat)($this->b)];
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->put("/admin/obat/{$dipilih->id}", ['satuan' => 'botol', 'harga_satuan' => 7000])->assertSessionHas('success');
    expect($dipilih->fresh())->satuan->toBe('botol')->nama_obat->toBe('PARASETAMOL')
        ->and($lain->fresh()->satuan)->toBe('tablet');

    $this->delete("/admin/obat/{$dipilih->id}")->assertSessionHas('success');
    expect($dipilih->fresh()->trashed())->toBeTrue()->and($lain->fresh()->trashed())->toBeFalse();
});

it('menolak nama obat ganda dalam satu unit, tetapi tidak antar unit', function () {
    ($this->obat)($this->b);
    $this->actingAs($this->a);

    $this->post('/obat', $this->isian)->assertSessionHas('success');
    $this->post('/obat', ['nama_obat' => ' parasetamol '] + $this->isian)->assertSessionHasErrors('nama_obat');
    expect(Obat::where('unit_id', $this->a->unit_id)->count())->toBe(1);

    $lain = ($this->obat)($this->a, ['nama_obat' => 'IBUPROFEN']);
    $this->put("/obat/{$lain->id}", $this->isian)->assertSessionHasErrors('nama_obat');
    $this->put("/obat/{$lain->id}", ['nama_obat' => 'ibuprofen'] + $this->isian)->assertSessionHas('success');
});

it('mengizinkan nama obat yang sudah dihapus dipakai lagi', function () {
    ($this->obat)($this->a)->delete();

    $this->actingAs($this->a)->post('/obat', $this->isian)->assertSessionHas('success');
    expect(Obat::count())->toBe(1)->and(Obat::withTrashed()->count())->toBe(2);
});

it('melewati unit yang sudah punya obat saat admin menambah', function () {
    $lama = ($this->obat)($this->a);
    $this->actingAs(Admin::factory()->create(), 'admin');

    $this->post('/admin/obat', $this->isian)->assertSessionHas('success', 'Obat berhasil ditambahkan ke 1 unit. 1 unit dilewati karena sudah memiliki obat ini.');
    expect(Obat::where('unit_id', $this->a->unit_id)->sole()->id)->toBe($lama->id)
        ->and(Obat::where('unit_id', $this->b->unit_id)->sole()->stok_sisa)->toBe(10)
        ->and(RekapitulasiObat::sole()->obat->unit_id)->toBe($this->b->unit_id)
        ->and(RiwayatStokObat::where('jenis', RiwayatStokObat::STOK_AWAL)->count())->toBe(2);

    $this->post('/admin/obat', $this->isian)->assertSessionHasErrors('nama_obat');
});

it('tetap bisa menambah obat saat bulan ini sudah divalidasi', function () {
    $admin = Admin::factory()->create();
    RekapitulasiValidasiGlobal::create(['bulan' => now()->month, 'tahun' => now()->year, 'validated_at' => now(), 'validated_by' => $admin->id]);

    $this->actingAs($admin, 'admin')->post('/admin/obat', $this->isian)->assertSessionHas('success');
    expect(Obat::count())->toBe(3)->and(RekapitulasiObat::count())->toBe(0);
});

it('menolak isian obat yang tidak valid', function (array $ubah, string $kolom) {
    $this->actingAs($this->a)->post('/obat', $ubah + $this->isian)->assertSessionHasErrors($kolom);
    expect(Obat::count())->toBe(0);
})->with([[['harga_satuan' => -1], 'harga_satuan'], [['stok_awal' => -5], 'stok_awal'], [['nama_obat' => '  '], 'nama_obat'], [['expired_date' => '2020-01-01'], 'expired_date']]);

it('mengubah pelanggaran data ganda di database menjadi pesan yang ramah', function () {
    Route::middleware('web')->post('/uji-ganda', fn () => throw new UniqueConstraintViolationException('sqlite', 'insert into rahasia', [], new Exception('UNIQUE')));

    $this->from('/obat')->post('/uji-ganda')->assertRedirect('/obat')
        ->assertSessionHas('error', 'Data yang sama baru saja disimpan. Muat ulang halaman, lalu periksa kembali.');
    $this->postJson('/uji-ganda')->assertStatus(409)->assertJsonMissingPath('exception')->assertDontSee('rahasia');
});
