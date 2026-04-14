<?php

namespace App\Policies;

use App\Models\Empleado;
use App\Models\User;

class EmpleadoPolicy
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
        return $user->hasAnyRole(['rrhh', 'supervisor']);
    }

    public function view(User $user, Empleado $empleado): bool
    {
        return $user->hasAnyRole(['rrhh', 'supervisor']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('rrhh');
    }

    public function update(User $user, Empleado $empleado): bool
    {
        return $user->hasRole('rrhh');
    }

    public function delete(User $user, Empleado $empleado): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
