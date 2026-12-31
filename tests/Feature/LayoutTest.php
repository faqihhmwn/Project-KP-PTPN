<?php

use App\Models\Admin;
use App\Models\User;

/** Isi menu profil di header. */
function menuProfil(string $html): string
{
    preg_match('/<li class="nav-item dropdown user-menu">.*?<\/nav>/s', $html, $cocok);

    return $cocok[0] ?? '';
}

it('memberi judul halaman memakai nama aplikasi, bukan bawaan template', function () {
    config(['app.name' => 'Simpelkes']);
    $this->actingAs(penggunaUnit(), 'web');

    $this->get(route('dashboard'))->assertSee('<title>Dashboard | Simpelkes</title>', false)->assertDontSee('AdminLTE v4');
    $this->get(route('obat.index'))->assertSee('<title>Daftar Obat | Simpelkes</title>', false);
});

it('menampilkan menu profil unit beserta tautan ganti kata sandi', function () {
    $user = penggunaUnit()->forceFill(['created_at' => '2025-03-10']);
    $menu = menuProfil($this->actingAs($user, 'web')->get(route('dashboard'))->getContent());

    expect($menu)->toContain(e($user->name), e($user->unit->nama), 'Bergabung sejak Maret 2025', route('profile.edit'), route('logout'));
});

it('menampilkan menu profil admin tanpa tautan ke halaman khusus unit', function () {
    $admin = Admin::factory()->create();
    $menu = menuProfil($this->actingAs($admin, 'admin')->get(route('dashboard'))->getContent());

    expect($menu)->toContain(e($admin->name), 'Admin Pusat', route('logout'))->not->toContain(route('profile.edit'));
});

it('tetap tampil untuk akun tanpa tanggal pembuatan', function () {
    $user = penggunaUnit();
    User::whereKey($user->id)->update(['created_at' => null]);

    $this->actingAs($user->fresh(), 'web')->get(route('dashboard'))->assertOk()->assertSee('Bergabung sejak -');
});

it('memuat Font Awesome dan jQuery sekali saja, tanpa skrip demo', function () {
    $html = $this->actingAs(penggunaUnit(), 'web')->get(route('obat.rekapitulasi'))->assertOk()->getContent();

    expect(preg_match_all('/<link[^>]+font-?awesome/i', $html))->toBe(1)
        ->and(preg_match_all('/<script[^>]+jquery/i', $html))->toBe(1)
        ->and($html)->not->toMatch('/apexcharts|jsvectormap|sortablejs|sales_chart/i');
});
