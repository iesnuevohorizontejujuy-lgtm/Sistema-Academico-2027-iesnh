<?php

namespace App\Policies;

use App\Models\OdijCarreraEquivalencia;
use App\Models\User;

class OdijCarreraEquivalenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('catalogo.view') || $user->can('integraciones.odij.sync');
    }

    public function view(User $user, OdijCarreraEquivalencia $equivalencia): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('configuracion.manage');
    }

    public function update(User $user, OdijCarreraEquivalencia $equivalencia): bool
    {
        return $user->can('configuracion.manage');
    }

    public function delete(User $user, OdijCarreraEquivalencia $equivalencia): bool
    {
        return $user->can('configuracion.manage');
    }
}
