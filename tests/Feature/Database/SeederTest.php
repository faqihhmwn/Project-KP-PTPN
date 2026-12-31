<?php

use App\Models\Bulan;
use App\Models\Kategori;
use App\Models\KategoriBiaya;
use App\Models\KategoriIuran;
use App\Models\KategoriKapitasi;
use App\Models\SubKategori;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\SubKategoriSeeder;
use Illuminate\Support\Facades\DB;

const TABEL_SEEDER = [
    'units', 'bulans', 'kategori', 'subkategori', 'kategori_biayas',
    'kategori_iurans', 'kategori_kapitasis', 'users', 'admins',
];

function jumlahBarisSeeder(): array
{
    return collect(TABEL_SEEDER)->mapWithKeys(fn ($tabel) => [$tabel => DB::table($tabel)->count()])->all();
}

it('tidak menggandakan data saat dijalankan dua kali', function () {
    $this->seed(DatabaseSeeder::class);
    $pertama = jumlahBarisSeeder();

    $this->seed(DatabaseSeeder::class);

    expect(jumlahBarisSeeder())->toBe($pertama)
        ->and($pertama)->toMatchArray(['bulans' => 12, 'kategori' => 16, 'subkategori' => 85]);
});

it('menjaga ID yang dipakai langsung di kode', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Kategori::orderBy('id')->pluck('id')->all())->toBe([...range(1, 15), 21])
        ->and(Kategori::find(21)->nama)->toBe('KATEGORI KHUSUS')
        ->and(SubKategori::orderBy('id')->pluck('id')->all())->toBe(range(1, 85))
        ->and(SubKategori::where('kategori_id', 21)->orderBy('id')->pluck('id')->all())->toBe([82, 83, 84, 85])
        ->and(SubKategori::find(82)->nama)->toBe('PEKERJA DISABILITAS')
        ->and(Bulan::find(12)->nama)->toBe('Desember')
        ->and(KategoriBiaya::orderBy('id')->pluck('id')->all())->toBe(range(1, 11))
        ->and(KategoriIuran::orderBy('id')->pluck('id')->all())->toBe(range(1, 6))
        ->and(KategoriKapitasi::orderBy('id')->pluck('id')->all())->toBe(range(1, 9));
});

it('menulis ID eksplisit walau dipanggil di luar perintah db:seed', function () {
    (new KategoriSeeder)->run();
    (new SubKategoriSeeder)->run();

    expect(Kategori::find(21))->not->toBeNull()->and(Kategori::find(16))->toBeNull();
});

it('tidak membuat akun contoh di production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    (new DatabaseSeeder)->setContainer($this->app)->run();

    expect(DB::table('users')->count())->toBe(0)->and(DB::table('admins')->count())->toBe(0);
});
