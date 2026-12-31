<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Pembantu untuk membatasi query dan isian ke unit pengguna.
 *
 * Boleh tidaknya sebuah baris data diakses diputuskan oleh Policy (lihat DataUnitPolicy),
 * lewat `Gate::authorize()`.
 */
trait MembatasiAksesUnit
{
    protected function adalahAdmin(): bool
    {
        return Auth::guard('admin')->check();
    }

    /**
     * Ambil unit milik pengguna unit yang sedang login.
     *
     * Akun tanpa unit ditolak. Kelas export menganggap unit kosong sebagai
     * "semua unit", sehingga meneruskan null akan membocorkan data unit lain.
     */
    protected function unitIdPengguna(): int
    {
        $unitId = Auth::guard('web')->user()?->unit_id;

        abort_if($unitId === null, 403, 'Akun Anda belum terhubung ke unit mana pun.');

        return (int) $unitId;
    }

    /**
     * Batasi query ke unit pengguna; admin tetap melihat semua unit.
     *
     * @template TQuery
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    protected function batasiKeUnit($query)
    {
        return $this->adalahAdmin() ? $query : $query->where('unit_id', $this->unitIdPengguna());
    }
}
