<?php

namespace App\Policies;

use App\Models\Materia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MateriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('catalogo.view');
    }

    public function view(User $user, Materia $materia): bool
    {
        return $user->can('catalogo.view');
    }

    public function create(User $user): bool
    {
        return $user->can('catalogo.manage');
    }

    public function update(User $user, Materia $materia): bool
    {
        return $user->can('catalogo.manage');
    }

    public function delete(User $user, Materia $materia): bool
    {
        if (! $user->can('catalogo.manage')) {
            return false;
        }

        $tieneCursadas = DB::table('cursadas')
            ->whereIn('clase_id', $materia->clases()->select('id'))
            ->exists();

        if ($tieneCursadas) {
            return false;
        }

        return ! DB::table('mesas_examenes')
            ->where('materia_id', $materia->id)
            ->exists();
    }
}
