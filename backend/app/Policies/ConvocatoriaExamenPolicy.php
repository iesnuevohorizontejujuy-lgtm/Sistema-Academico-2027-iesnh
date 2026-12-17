<?php

namespace App\Policies;

use App\Models\ConvocatoriaExamen;
use App\Models\User;

class ConvocatoriaExamenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('convocatorias_mesas.manage');
    }

    public function view(User $user, ConvocatoriaExamen $convocatoria): bool
    {
        return $user->can('convocatorias_mesas.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('convocatorias_mesas.manage');
    }

    public function update(User $user, ConvocatoriaExamen $convocatoria): bool
    {
        return $user->can('convocatorias_mesas.manage');
    }

    public function delete(User $user, ConvocatoriaExamen $convocatoria): bool
    {
        if (! $user->can('convocatorias_mesas.manage')) {
            return false;
        }

        return ! $convocatoria->mesas()->exists() && ! $convocatoria->fichas()->exists();
    }

    public function restore(User $user, ConvocatoriaExamen $convocatoria): bool
    {
        return $user->can('convocatorias_mesas.manage');
    }
}
