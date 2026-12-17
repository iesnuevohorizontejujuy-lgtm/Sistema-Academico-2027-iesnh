<?php

namespace App\Policies;

use App\Models\ActaVolante;
use App\Models\User;

class ActaVolantePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('actas_volantes.view');
    }

    public function view(User $user, ActaVolante $acta): bool
    {
        return $user->can('actas_volantes.view');
    }

    public function create(User $user): bool
    {
        return $user->can('actas_volantes.generate');
    }

    public function update(User $user, ActaVolante $acta): bool
    {
        return $user->can('actas_volantes.generate');
    }

    public function delete(User $user, ActaVolante $acta): bool
    {
        return false;
    }
}
