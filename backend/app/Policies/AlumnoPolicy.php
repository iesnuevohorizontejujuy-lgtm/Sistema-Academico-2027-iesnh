<?php

namespace App\Policies;

use App\Models\Alumno;
use App\Models\User;
use App\Support\BackendRoleAssignments;

class AlumnoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('alumnos.view');
    }

    public function view(User $user, Alumno $alumno): bool
    {
        return $user->can('alumnos.view');
    }

    public function create(User $user): bool
    {
        return $user->can('alumnos.create');
    }

    public function update(User $user, Alumno $alumno): bool
    {
        return $user->can('alumnos.update');
    }

    public function delete(User $user, Alumno $alumno): bool
    {
        return $user->hasRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    }

    public function verifyDocuments(User $user, Alumno $alumno): bool
    {
        return $user->can('alumnos.verify_documents');
    }

    public function changeCareer(User $user, Alumno $alumno): bool
    {
        return $user->can('alumnos.change_career');
    }
}
