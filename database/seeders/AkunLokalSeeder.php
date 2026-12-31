<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Akun contoh untuk pengembangan. Semua kata sandinya "password",
 * jadi seeder ini menolak jalan di luar environment local dan testing.
 */
class AkunLokalSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('AkunLokalSeeder dilewati: hanya untuk environment local atau testing.');

            return;
        }

        Model::unguarded(function () {
            Admin::firstOrCreate(
                ['email' => 'admin@example.test'],
                ['name' => 'Admin Lokal', 'password' => 'password', 'email_verified_at' => now()]
            );

            foreach (['BEGE', 'BEKI'] as $unit) {
                User::firstOrCreate(
                    ['email' => strtolower($unit).'@example.test'],
                    [
                        'name' => "Petugas $unit",
                        'password' => 'password',
                        'email_verified_at' => now(),
                        'unit_id' => Unit::where('nama', $unit)->value('id'),
                    ]
                );
            }
        });
    }
}
