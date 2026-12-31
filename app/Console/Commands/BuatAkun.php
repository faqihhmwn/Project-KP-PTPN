<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class BuatAkun extends Command
{
    protected $signature = 'akun:buat
        {jenis? : admin atau unit}
        {--nama= : Nama pemilik akun}
        {--email= : Email untuk login}
        {--unit= : ID atau nama unit, khusus akun unit}
        {--acak : Buat kata sandi acak dan tampilkan sekali}';

    protected $description = 'Buat akun admin atau akun unit (pengganti registrasi publik)';

    public function handle(): int
    {
        $jenis = $this->argument('jenis') ?? $this->choice('Jenis akun', ['unit', 'admin'], 'unit');

        if (! in_array($jenis, ['admin', 'unit'], true)) {
            $this->error('Jenis akun harus "admin" atau "unit".');

            return self::INVALID;
        }

        $unit = $jenis === 'unit' ? $this->cariUnit() : null;

        if ($jenis === 'unit' && ! $unit) {
            $this->error('Unit tidak ditemukan. Isi dengan ID atau nama unit yang persis sama.');

            return self::FAILURE;
        }

        // Kata sandi tidak diterima sebagai opsi karena akan tersimpan di riwayat terminal
        $acak = $this->option('acak') || ! $this->input->isInteractive();
        $nama = $this->option('nama') ?? $this->ask('Nama');
        $email = $this->option('email') ?? $this->ask('Email');
        $sandi = $acak ? Str::password(16, symbols: false) : $this->secret('Kata sandi (minimal 8 karakter)');

        $validator = Validator::make([
            'nama' => $nama,
            'email' => $email,
            'kata sandi' => $sandi,
            'kata sandi_confirmation' => $acak ? $sandi : $this->secret('Ulangi kata sandi'),
        ], [
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.($unit ? 'users' : 'admins').',email'],
            'kata sandi' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            return self::FAILURE;
        }

        $data = ['name' => $nama, 'email' => $email, 'password' => $sandi];
        $unit ? User::create($data + ['unit_id' => $unit->id]) : Admin::create($data);

        $this->info($unit ? "Akun unit {$unit->nama} untuk $email berhasil dibuat." : "Akun admin untuk $email berhasil dibuat.");

        if ($acak) {
            $this->warn("Kata sandi (hanya ditampilkan sekali): $sandi");
        }

        return self::SUCCESS;
    }

    private function cariUnit(): ?Unit
    {
        $isian = $this->option('unit') ?? $this->anticipate('Nama unit', Unit::orderBy('nama')->pluck('nama')->all());

        return ctype_digit((string) $isian) ? Unit::find($isian) : Unit::where('nama', $isian)->first();
    }
}
