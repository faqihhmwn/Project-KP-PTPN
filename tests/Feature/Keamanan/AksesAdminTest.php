<?php

use App\Models\Admin;
use App\Models\Obat;
use App\Models\Unit;
use Database\Seeders\DatabaseSeeder;

it('menolak akun unit dan tamu di semua route khusus admin', function () {
    $pengguna = penggunaUnit();
    $obat = Obat::factory()->create(['unit_id' => $pengguna->unit_id]);
    $routes = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => in_array('admin', $route->gatherMiddleware()));

    // 34 aksi laporan, validasi dashboard, semua rekap biaya, dan semua halaman obat admin
    expect($routes->count())->toBeGreaterThan(65);
    expect($routes->filter(fn ($route) => preg_match('#^(rekap|admin)/#', $route->uri()))->count())
        ->toBe(collect(app('router')->getRoutes()->getRoutes())->filter(fn ($route) => preg_match('#^(rekap|admin)/#', $route->uri()))->count());

    foreach ($routes as $route) {
        $url = '/'.preg_replace(['/\{obat\}/', '/\{\w+\??\}/'], [$obat->id, '1'], $route->uri());

        $this->app['auth']->forgetGuards();
        $this->call($route->methods()[0], $url)->assertRedirect('/login');
        $this->actingAs($pengguna, 'web')->call($route->methods()[0], $url)->assertForbidden();
    }

    expect($obat->fresh()->trashed())->toBeFalse();
});

it('tidak mengirim data unit lain ke halaman unit', function () {
    $this->seed(DatabaseSeeder::class);
    $lain = Unit::create(['nama' => 'UNIT RAHASIA']);
    $this->actingAs(penggunaUnit());

    $halaman = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => in_array('GET', $route->methods()) && preg_match('#^laporan/[\w-]+(/index)?$#', $route->uri()))
        ->map->uri();
    expect($halaman->count())->toBeGreaterThan(15);

    foreach ([...$halaman, 'dashboard', 'obat', 'obat/rekapitulasi/bulanan'] as $url) {
        $this->get("/$url")->assertOk()->assertDontSee($lain->nama);
    }
});

it('hanya kembali ke alamat di dalam aplikasi', function (string $tujuan) {
    $pengguna = penggunaUnit();
    $obat = Obat::factory()->create(['nama_obat' => 'PARASETAMOL', 'unit_id' => $pengguna->unit_id]);
    $isian = ['nama_obat' => 'PARASETAMOL', 'satuan' => 'tablet', 'harga_satuan' => 1, 'return_url' => $tujuan];

    $this->actingAs($pengguna)->put("/obat/{$obat->id}", $isian)->assertRedirect('/obat');
    foreach (['', '/edit'] as $halaman) {
        $this->get("/obat/{$obat->id}$halaman?return_url=".urlencode($tujuan))->assertOk()->assertDontSee(e($tujuan), false);
    }

    $this->app['auth']->forgetGuards();
    $this->actingAs(Admin::factory()->create(), 'admin')->put("/admin/obat/{$obat->id}", $isian)
        ->assertRedirect("/admin/obat?unit_id={$pengguna->unit_id}");
})->with(['https://jahat.example/login', '//jahat.example', '/\\jahat.example', 'javascript:alert(1)', 'http://localhost.jahat.example/']);

it('tetap kembali ke halaman asal yang sah', function () {
    $pengguna = penggunaUnit();
    $obat = Obat::factory()->create(['nama_obat' => 'PARASETAMOL', 'unit_id' => $pengguna->unit_id]);

    $this->actingAs($pengguna)
        ->put("/obat/{$obat->id}", ['nama_obat' => 'PARASETAMOL', 'satuan' => 'tablet', 'harga_satuan' => 1, 'return_url' => url('/obat?page=2')])
        ->assertRedirect('/obat?page=2');
});
