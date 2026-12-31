<?php

use App\Models\Admin;
use App\Models\User;

/** Isian form login; kata sandi bawaan factory adalah "password". */
function isianLogin(User|Admin $akun, string $sandi = 'password'): array
{
    return ['email' => $akun->email, 'password' => $sandi, 'login_as' => $akun instanceof Admin ? 'admin' : 'user'];
}

it('memakai tabel akun sesuai pilihan jenis akun', function () {
    $admin = Admin::factory()->create();

    $this->post('/login', ['login_as' => 'user'] + isianLogin($admin))->assertSessionHasErrors('email');
    $this->assertGuest('web')->assertGuest('admin');

    $this->post('/login', isianLogin($admin))->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($admin, 'admin')->assertGuest('web');
});

it('membatasi percobaan login yang gagal', function (string $kelas) {
    $akun = $kelas::factory()->create();

    foreach (range(1, 5) as $_) {
        $this->post('/login', isianLogin($akun, 'salah'))->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    // Kata sandi yang benar pun ditahan sampai jeda selesai
    $this->post('/login', isianLogin($akun))->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan login');
    $this->assertGuest('web')->assertGuest('admin');

    $this->travel(61)->seconds();
    $this->post('/login', isianLogin($akun))->assertSessionHasNoErrors()->assertRedirect('/dashboard');
})->with([[User::class], [Admin::class]]);

it('menganggap kedua jenis akun sudah login di halaman login', function (string $kelas, string $guard) {
    $this->actingAs($kelas::factory()->create(), $guard)->get('/login')->assertRedirect('/dashboard');
})->with([[User::class, 'web'], [Admin::class, 'admin']]);

it('mengeluarkan kedua guard saat logout', function () {
    $this->actingAs(User::factory()->create(), 'web')->actingAs(Admin::factory()->create(), 'admin');

    $this->post('/logout')->assertRedirect('/login');

    $this->assertGuest('web')->assertGuest('admin');
});
