<?php

namespace App\Policies;

use App\Models\OdijSincronizacion;
use App\Models\User;

class OdijSincronizacionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('integraciones.odij.sync');
    }

    public function view(User $user, OdijSincronizacion $sincronizacion): bool
    {
        return $user->can('integraciones.odij.sync');
    }

    public function create(User $user): bool
    {
        return $user->can('integraciones.odij.sync');
    }
}
