<?php

it('mengarahkan halaman utama ke dashboard', function () {
    $response = $this->get('/');

    $response->assertRedirect('/dashboard');
});
