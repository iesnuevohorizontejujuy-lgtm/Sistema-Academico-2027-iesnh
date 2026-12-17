<?php

namespace App\Policies;

use App\Models\TramiteAcademico;
use App\Models\User;

class TramiteAcademicoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tramites.view');
    }

    public function view(User $user, TramiteAcademico $tramiteAcademico): bool
    {
        return $user->can('tramites.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TramiteAcademico $tramiteAcademico): bool
    {
        return $user->can('tramites.manage');
    }

    public function delete(User $user, TramiteAcademico $tramiteAcademico): bool
    {
        return false;
    }

    public function exportBegu(User $user): bool
    {
        return $user->can('tramites.export_begu');
    }
}
