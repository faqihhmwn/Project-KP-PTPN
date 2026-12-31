<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Aturan akses antar-unit yang dipakai bersama oleh semua controller.
 *
 * - Admin (guard `admin`) boleh mengakses data semua unit.
 * - Pengguna unit (guard `web`) hanya boleh mengakses data unitnya sendiri.
 */
trait MembatasiAksesUnit
{
    /**
     * Hentikan permintaan (403) jika data bukan milik unit pengguna.
     *
     * @param  Model  $data  Model apa pun yang memiliki kolom `unit_id`.
     */
    protected function pastikanMilikUnit(Model $data): void
    {
        if (Auth::guard('admin')->check()) {
            return;
        }

        abort_unless(
            (int) $data->unit_id === $this->unitIdPengguna(),
            403,
            'Anda tidak memiliki akses ke data unit lain.'
        );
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
}
