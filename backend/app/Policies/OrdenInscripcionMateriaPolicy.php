<?php

namespace App\Policies;

use App\Models\OrdenInscripcionMateria;
use App\Models\User;

class OrdenInscripcionMateriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inscripciones_materias.manage');
    }

    public function view(User $user, OrdenInscripcionMateria $orden): bool
    {
        return $user->can('inscripciones_materias.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('inscripciones_materias.manage');
    }

    public function update(User $user, OrdenInscripcionMateria $orden): bool
    {
        return false;
    }

    public function delete(User $user, OrdenInscripcionMateria $orden): bool
    {
        return false;
    }
}
