<?php

use App\Models\Unit;
use App\Models\User;

it('menutup registrasi publik', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Penyusup',
        'email' => 'penyusup@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'unit_id' => Unit::create(['nama' => 'UNIT UJI'])->id,
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::count())->toBe(0);
});
