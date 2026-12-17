<?php

namespace App\Policies;

use App\Models\PeriodoInscripcionMateria;
use App\Models\User;

class PeriodoInscripcionMateriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('periodos_materias.manage');
    }

    public function view(User $user, PeriodoInscripcionMateria $periodo): bool
    {
        return $user->can('periodos_materias.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('periodos_materias.manage');
    }

    public function update(User $user, PeriodoInscripcionMateria $periodo): bool
    {
        return $user->can('periodos_materias.manage');
    }

    public function delete(User $user, PeriodoInscripcionMateria $periodo): bool
    {
        if (! $user->can('periodos_materias.manage')) {
            return false;
        }

        return ! $periodo->ordenes()->exists();
    }

    public function restore(User $user, PeriodoInscripcionMateria $periodo): bool
    {
        return $user->can('periodos_materias.manage');
    }
}
