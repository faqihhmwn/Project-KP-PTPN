<?php

use App\Models\Admin;
use App\Models\InputManual;
use App\Models\LaporanApproval;
use App\Models\LaporanBulanan;
use App\Models\SubKategori;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\SubKategoriSeeder;

beforeEach(function () {
    $this->seed([KategoriSeeder::class, SubKategoriSeeder::class]);
    $this->pengguna = penggunaUnit();
    $this->admin = Admin::factory()->create();
    $this->periode = ['unit_id' => $this->pengguna->unit_id, 'bulan' => 3, 'tahun' => 2025];

    // Isian lengkap untuk satu kategori
    $this->isian = fn (int $kategori, int $jumlah = 4) => $this->periode
        + ['jumlah' => SubKategori::where('kategori_id', $kategori)->pluck('id')->mapWithKeys(fn ($id) => [$id => $jumlah])->all()];
    $this->sebagaiAdmin = function () {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->admin, 'admin');
    };
});

it('mengunci laporan yang disetujui, juga untuk admin, sampai persetujuan dibatalkan', function () {
    $this->actingAs($this->pengguna)->post('/laporan/penyakit/store', ($this->isian)(2))->assertSessionHas('success');
    $laporan = LaporanBulanan::first();
    $ubah = fn (int $jumlah) => $this->put("/laporan/penyakit/update/{$laporan->id}", ['jumlah' => $jumlah]);

    ($this->sebagaiAdmin)()->post('/laporan/penyakit/approve', $this->periode)->assertSessionHas('success');
    $ubah(50)->assertSessionHas('error');

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->pengguna, 'web');
    $ubah(50)->assertSessionHas('error');
    $this->putJson("/laporan/penyakit/update/{$laporan->id}", ['jumlah' => 50])->assertStatus(423);
    expect($laporan->fresh()->jumlah)->toEqual(4);

    ($this->sebagaiAdmin)()->post('/laporan/penyakit/unapprove', $this->periode)->assertSessionHas('success');
    $ubah(50)->assertSessionHas('success');
    expect($laporan->fresh()->jumlah)->toEqual(50);
});

it('menolak laporan baru di periode yang sudah disetujui', function () {
    LaporanApproval::create($this->periode + ['kategori_id' => 2, 'approved_by' => $this->admin->id, 'approved_at' => now()]);

    $this->actingAs($this->pengguna)->post('/laporan/penyakit/store', ($this->isian)(2))->assertSessionHas('error');
    expect(LaporanBulanan::count())->toBe(0);

    // Persetujuan satu kategori tidak mengunci kategori lain
    $this->post('/laporan/opname/store', ($this->isian)(3))->assertSessionHas('success');
});

it('menolak isian laporan yang tidak valid', function () {
    $this->actingAs($this->pengguna);
    $isian = ($this->isian)(2);
    $jumlah = $isian['jumlah'];

    $kasus = [
        'jumlah' => [
            ['jumlah' => $jumlah + [25 => 1]], // subkategori milik kategori lain
            ['jumlah' => array_slice($jumlah, 1, null, true)], // tidak lengkap
        ],
        'jumlah.9' => [['jumlah' => [9 => -1] + $jumlah], ['jumlah' => [9 => 1.5] + $jumlah], ['jumlah' => [9 => ''] + $jumlah]],
        'bulan' => [['bulan' => 13], ['bulan' => 0]],
        'tahun' => [['tahun' => 1999], ['tahun' => date('Y') + 1]],
    ];

    foreach ($kasus as $kolom => $daftar) {
        foreach ($daftar as $ubah) {
            $this->post('/laporan/penyakit/store', $ubah + $isian)->assertSessionHasErrors($kolom);
        }
    }

    expect(LaporanBulanan::count())->toBe(0);
});

it('menyimpan untuk unit sendiri walau unit lain yang dikirim, dan menolak kiriman kedua', function () {
    $lain = penggunaUnit();
    $isian = ['unit_id' => $lain->unit_id] + ($this->isian)(2);

    $this->actingAs($this->pengguna)->post('/laporan/penyakit/store', $isian)->assertSessionHas('success');
    expect(LaporanBulanan::distinct()->pluck('unit_id')->all())->toBe([$this->pengguna->unit_id]);

    $jumlahBaris = LaporanBulanan::count();
    $this->post('/laporan/penyakit/store', $isian)->assertSessionHas('error');
    expect(LaporanBulanan::count())->toBe($jumlahBaris);
});

it('menghasilkan 404 untuk laporan jenis lain', function () {
    $laporan = LaporanBulanan::create($this->periode + ['kategori_id' => 3, 'subkategori_id' => 25, 'jumlah' => 7]);

    $this->actingAs($this->pengguna)->put("/laporan/penyakit/update/{$laporan->id}", ['jumlah' => 9])->assertNotFound();
    ($this->sebagaiAdmin)()->put("/laporan/penyakit/update/{$laporan->id}", ['jumlah' => 9])->assertNotFound();
    expect($laporan->fresh()->jumlah)->toEqual(7);
});

it('mengunci kategori khusus di periode asal dan tujuan', function () {
    $isian = ['subkategori_id' => 83, 'nama' => 'PEKERJA', 'status' => 'Tetap'];
    $data = InputManual::create($this->periode + $isian);
    LaporanApproval::create(['bulan' => 4] + $this->periode + ['kategori_id' => 21, 'approved_by' => $this->admin->id, 'approved_at' => now()]);
    $url = "/laporan/kategori-khusus/update/{$data->id}";

    $this->actingAs($this->pengguna)->put($url, ['bulan' => 4] + $this->periode + $isian)->assertSessionHas('error');
    expect($data->fresh()->bulan)->toEqual(3);
    $this->put($url, ['nama' => 'PEKERJA BARU'] + $this->periode + $isian)->assertSessionHas('success');

    $data->update(['bulan' => 4]);
    $this->put($url, $this->periode + $isian)->assertSessionHas('error');
    ($this->sebagaiAdmin)()->delete("/laporan/kategori-khusus/destroy/{$data->id}")->assertSessionHas('error');
    expect($data->fresh()->bulan)->toEqual(4);
});

it('memvalidasi kategori khusus dan melindungi data unit lain', function () {
    $isian = $this->periode + ['subkategori_id' => 82, 'nama' => 'PEKERJA', 'status' => 'Tetap'];
    $milikLain = InputManual::create(['unit_id' => penggunaUnit()->unit_id, 'subkategori_id' => 83] + $isian);

    $this->actingAs($this->pengguna);
    $this->post('/laporan/kategori-khusus/store', $isian)->assertSessionHasErrors('jenis_disabilitas');
    $this->post('/laporan/kategori-khusus/store', ['subkategori_id' => 9] + $isian)->assertSessionHasErrors('subkategori_id');
    $this->put("/laporan/kategori-khusus/update/{$milikLain->id}", $isian)->assertForbidden();

    $this->post('/laporan/kategori-khusus/store', ['subkategori_id' => 83, 'jenis_disabilitas' => 'TIDAK RELEVAN'] + $isian)->assertSessionHas('success');
    expect(InputManual::latest('id')->first()->jenis_disabilitas)->toBeNull();
});

it('menampilkan pesan validasi dalam bahasa Indonesia', function () {
    $this->actingAs($this->pengguna)->from('/laporan/penyakit')->followingRedirects()
        ->post('/laporan/penyakit/store', ['bulan' => ''] + ($this->isian)(2))
        ->assertSee('Bulan wajib diisi.');
});

it('tidak menampilkan tombol edit admin pada laporan yang disetujui', function () {
    LaporanBulanan::create($this->periode + ['kategori_id' => 3, 'subkategori_id' => 25, 'jumlah' => 7]);
    ($this->sebagaiAdmin)()->get('/laporan/opname')->assertOk()->assertSee('data-bs-target="#editModal', false);

    $this->post('/laporan/opname/approve', $this->periode);
    $this->get('/laporan/opname')->assertOk()->assertDontSee('data-bs-target="#editModal', false);
});
