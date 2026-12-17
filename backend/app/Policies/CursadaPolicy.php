<?php

namespace App\Policies;

use App\Models\Cursada;
use App\Models\User;

class CursadaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('libro_matriz.view') || $user->can('cursadas.close_docente');
    }

    public function view(User $user, Cursada $cursada): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Cursada $cursada): bool
    {
        return $user->can('libro_matriz.manage');
    }

    public function delete(User $user, Cursada $cursada): bool
    {
        return false;
    }
}
