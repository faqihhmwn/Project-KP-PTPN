<?php

use App\Models\Admin;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->unit = Unit::create(['nama' => 'UNIT ALFA']));

it('membuat akun unit dengan kata sandi yang diketik', function () {
    $this->artisan('akun:buat unit --nama=Petugas --email=petugas@example.test --unit="UNIT ALFA"')
        ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia-uji')
        ->expectsQuestion('Ulangi kata sandi', 'rahasia-uji')
        ->assertSuccessful();

    $user = User::sole();
    expect($user->unit_id)->toBe($this->unit->id)->and(Hash::check('rahasia-uji', $user->password))->toBeTrue();
});

it('membuat akun admin dengan kata sandi acak yang bisa dipakai', function () {
    Artisan::call('akun:buat admin --nama=Admin --email=admin@example.test --acak');

    preg_match('/ditampilkan sekali\): (\S+)/', Artisan::output(), $cocok);
    expect(Hash::check($cocok[1], Admin::sole()->password))->toBeTrue()->and(User::count())->toBe(0);
});

it('menolak data akun yang tidak valid', function (string $perintah) {
    User::factory()->create(['email' => 'dipakai@example.test']);

    $this->artisan($perintah)->assertFailed();
    expect(User::count())->toBe(1);
})->with([
    'email sudah dipakai' => 'akun:buat unit --nama=A --email=dipakai@example.test --unit="UNIT ALFA" --acak',
    'email tidak valid' => 'akun:buat unit --nama=A --email=bukan-email --unit="UNIT ALFA" --acak',
    'unit tidak ada' => 'akun:buat unit --nama=A --email=baru@example.test --unit=TIDAKADA --acak',
    'jenis tidak dikenal' => 'akun:buat bos --nama=A --email=baru@example.test --acak',
]);
