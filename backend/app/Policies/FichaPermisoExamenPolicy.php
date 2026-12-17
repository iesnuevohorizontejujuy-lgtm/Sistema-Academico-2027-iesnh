<?php

namespace App\Policies;

use App\Models\FichaPermisoExamen;
use App\Models\User;

class FichaPermisoExamenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('permisos_examen.view');
    }

    public function view(User $user, FichaPermisoExamen $ficha): bool
    {
        return $user->can('permisos_examen.view');
    }

    public function create(User $user): bool
    {
        return $user->can('permisos_examen.manage');
    }

    public function update(User $user, FichaPermisoExamen $ficha): bool
    {
        return false;
    }

    public function delete(User $user, FichaPermisoExamen $ficha): bool
    {
        return false;
    }
}
