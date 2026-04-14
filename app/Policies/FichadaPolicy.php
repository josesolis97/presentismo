<?php

namespace App\Policies;

use App\Models\Fichada;
use App\Models\User;

class FichadaPolicy
{
    /**
     * super_admin bypasses all checks below.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['rrhh', 'supervisor', 'operador']);
    }

    public function view(User $user, Fichada $fichada): bool
    {
        return $user->hasAnyRole(['rrhh', 'supervisor', 'operador']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['rrhh', 'operador']);
    }

    public function update(User $user, Fichada $fichada): bool
    {
        return $user->hasAnyRole(['rrhh', 'operador']);
    }

    public function delete(User $user, Fichada $fichada): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
