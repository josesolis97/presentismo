<?php

namespace App\Policies;

use App\Models\Indumentaria;
use App\Models\User;

class IndumentariaPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole('rrhh');
    }

    public function view(User $user, Indumentaria $indumentaria): bool
    {
        return $user->hasRole('rrhh');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('rrhh');
    }

    public function update(User $user, Indumentaria $indumentaria): bool
    {
        return $user->hasRole('rrhh');
    }

    public function delete(User $user, Indumentaria $indumentaria): bool
    {
        return $user->hasRole('rrhh');
    }
}
