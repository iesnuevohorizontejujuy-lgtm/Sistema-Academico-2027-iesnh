<?php

namespace App\Policies;

use App\Models\Curso;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CursoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cursos.view');
    }

    public function view(User $user, Curso $curso): bool
    {
        return $user->can('cursos.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cursos.manage');
    }

    public function update(User $user, Curso $curso): bool
    {
        return $user->can('cursos.manage');
    }

    public function delete(User $user, Curso $curso): bool
    {
        if (! $user->can('cursos.manage')) {
            return false;
        }

        if ($curso->alumnoCursos()->exists()) {
            return false;
        }

        return ! DB::table('cursadas')
            ->whereIn('clase_id', $curso->clases()->select('id'))
            ->exists();
    }
}
