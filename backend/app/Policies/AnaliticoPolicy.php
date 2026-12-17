<?php

namespace App\Policies;

use App\Models\Analitico;
use App\Models\User;

class AnaliticoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('libro_matriz.view');
    }

    public function view(User $user, Analitico $analitico): bool
    {
        return $user->can('libro_matriz.view');
    }

    public function create(User $user): bool
    {
        return $user->can('libro_matriz.manage');
    }

    public function update(User $user, Analitico $analitico): bool
    {
        return $user->can('libro_matriz.manage');
    }

    public function delete(User $user, Analitico $analitico): bool
    {
        return false;
    }
}
