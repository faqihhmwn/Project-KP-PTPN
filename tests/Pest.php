<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Pengguna unit; unit dibuat otomatis jika tidak diberikan.
 */
function penggunaUnit(?App\Models\Unit $unit = null): App\Models\User
{
    $unit ??= App\Models\Unit::create(['nama' => fake()->unique()->lexify('UNIT ??????')]);

    return App\Models\User::factory()->create(['unit_id' => $unit->id]);
}

/**
 * Isi lembar pertama berkas Excel yang diunduh, sebagai teks.
 */
function isiExcel(Illuminate\Testing\TestResponse $respons): string
{
    $berkas = $respons->assertOk()->baseResponse->getFile()->getPathname();
    $baris = PhpOffice\PhpSpreadsheet\IOFactory::load($berkas)->getActiveSheet()->toArray();

    return implode("\n", array_map(fn ($kolom) => implode('|', $kolom), $baris));
}
