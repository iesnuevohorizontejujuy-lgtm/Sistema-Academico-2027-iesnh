<?php

namespace App\Policies;

use App\Models\TipoTramite;
use App\Models\User;

class TipoTramitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('configuracion.manage') || $user->can('tramites.view');
    }

    public function view(User $user, TipoTramite $tipoTramite): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('configuracion.manage');
    }

    public function update(User $user, TipoTramite $tipoTramite): bool
    {
        return $user->can('configuracion.manage');
    }

    public function delete(User $user, TipoTramite $tipoTramite): bool
    {
        return $user->can('configuracion.manage');
    }
}
