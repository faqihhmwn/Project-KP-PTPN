<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

class InputManualPolicy extends DataUnitPolicy
{
    public function delete(User|Admin $akun, Model $data): Response
    {
        return $this->khususAdmin($akun);
    }
}
