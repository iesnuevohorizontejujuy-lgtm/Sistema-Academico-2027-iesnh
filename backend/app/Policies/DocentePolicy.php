<?php

namespace App\Policies;

use App\Models\Docente;
use App\Models\User;
use App\Support\BackendRoleAssignments;

class DocentePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('docentes.assign') || $user->can('cursos.view');
    }

    public function view(User $user, Docente $docente): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('docentes.assign') || $user->can('cursos.manage');
    }

    public function update(User $user, Docente $docente): bool
    {
        return $user->can('docentes.assign') || $user->can('cursos.manage');
    }

    public function delete(User $user, Docente $docente): bool
    {
        return $user->hasRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    }
}
