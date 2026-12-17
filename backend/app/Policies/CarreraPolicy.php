<?php

namespace App\Policies;

use App\Models\Carrera;
use App\Models\User;

class CarreraPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('catalogo.view');
    }

    public function view(User $user, Carrera $carrera): bool
    {
        return $user->can('catalogo.view');
    }

    public function create(User $user): bool
    {
        return $user->can('catalogo.manage');
    }

    public function update(User $user, Carrera $carrera): bool
    {
        return $user->can('catalogo.manage');
    }

    public function delete(User $user, Carrera $carrera): bool
    {
        if (! $user->can('catalogo.manage')) {
            return false;
        }

        return ! $carrera->alumnoCarreras()->exists() && ! $carrera->cursos()->exists();
    }

    public function restore(User $user, Carrera $carrera): bool
    {
        return $user->can('catalogo.manage');
    }

    public function forceDelete(User $user, Carrera $carrera): bool
    {
        return false;
    }
}
