<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu-satunya tempat aturan akses antar-unit:
 * admin boleh mengakses data semua unit, akun unit hanya data unitnya sendiri.
 */
abstract class DataUnitPolicy
{
    public function view(User|Admin $akun, Model $data): Response
    {
        return $this->unitSamaAtauAdmin($akun, $data);
    }

    public function update(User|Admin $akun, Model $data): Response
    {
        return $this->unitSamaAtauAdmin($akun, $data);
    }

    public function delete(User|Admin $akun, Model $data): Response
    {
        return $this->unitSamaAtauAdmin($akun, $data);
    }

    protected function unitSamaAtauAdmin(User|Admin $akun, Model $data): Response
    {
        if ($akun instanceof Admin) {
            return Response::allow();
        }

        // Data dan akun yang sama-sama tanpa unit tidak dianggap satu unit
        return $akun->unit_id !== null && (int) $akun->unit_id === (int) $data->unit_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki akses ke data unit lain.');
    }

    protected function khususAdmin(User|Admin $akun): Response
    {
        return $akun instanceof Admin
            ? Response::allow()
            : Response::deny('Hanya admin yang dapat menghapus data ini.');
    }
}
