<?php

namespace App\Policies;

use App\Models\MesaExamen;
use App\Models\User;

class MesaExamenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('mesas_examen.view');
    }

    public function view(User $user, MesaExamen $mesa): bool
    {
        return $user->can('mesas_examen.view');
    }

    public function create(User $user): bool
    {
        return $user->can('mesas_examen.manage');
    }

    public function update(User $user, MesaExamen $mesa): bool
    {
        return $user->can('mesas_examen.manage');
    }

    public function delete(User $user, MesaExamen $mesa): bool
    {
        if (! $user->can('mesas_examen.manage')) {
            return false;
        }

        return ! $mesa->inscripciones()->exists()
            && ! $mesa->fichaItems()->exists()
            && ! $mesa->actasVolantes()->exists();
    }
}
