<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class BackendRoleAssignments
{
    public const ROLE_SUPERADMIN = 'superadmin';

    public const ROLE_PRECEPTOR = 'preceptor';

    public const ROLE_DOCENTE = 'docente';

    public const ROLE_ALUMNO = 'alumno';

    /**
     * @return list<string>
     */
    public static function allRoles(): array
    {
        return [
            self::ROLE_SUPERADMIN,
            self::ROLE_PRECEPTOR,
            self::ROLE_DOCENTE,
            self::ROLE_ALUMNO,
        ];
    }

    /**
     * @return list<string>
     */
    public static function panelRoles(): array
    {
        return [
            self::ROLE_SUPERADMIN,
            self::ROLE_PRECEPTOR,
        ];
    }

    /**
     * @return list<string>
     */
    public static function allPermissions(): array
    {
        return [
            'admin.users.manage',
            'admin.roles.manage',
            'configuracion.manage',
            'catalogo.view',
            'catalogo.manage',
            'cursos.view',
            'cursos.manage',
            'docentes.assign',
            'alumnos.view',
            'alumnos.create',
            'alumnos.update',
            'alumnos.change_career',
            'alumnos.verify_documents',
            'periodos_materias.manage',
            'inscripciones_materias.manage',
            'cursadas.close_docente',
            'libro_matriz.view',
            'libro_matriz.manage',
            'convocatorias_mesas.manage',
            'mesas_examen.view',
            'mesas_examen.manage',
            'mesas_examen.close',
            'permisos_examen.view',
            'permisos_examen.manage',
            'actas_volantes.view',
            'actas_volantes.generate',
            'actas_volantes.close',
            'tramites.view',
            'tramites.manage',
            'tramites.export_begu',
            'integraciones.odij.sync',
        ];
    }

    /**
     * @return list<string>
     */
    public static function preceptorPermissions(): array
    {
        return [
            'catalogo.view',
            'cursos.view',
            'cursos.manage',
            'docentes.assign',
            'alumnos.view',
            'alumnos.create',
            'alumnos.update',
            'alumnos.change_career',
            'alumnos.verify_documents',
            'periodos_materias.manage',
            'inscripciones_materias.manage',
            'cursadas.close_docente',
            'libro_matriz.view',
            'libro_matriz.manage',
            'convocatorias_mesas.manage',
            'mesas_examen.view',
            'mesas_examen.manage',
            'mesas_examen.close',
            'permisos_examen.view',
            'permisos_examen.manage',
            'actas_volantes.view',
            'actas_volantes.generate',
            'actas_volantes.close',
            'tramites.view',
            'tramites.manage',
            'tramites.export_begu',
            'integraciones.odij.sync',
        ];
    }

    public static function canManageUser(User $actor, ?User $target = null): bool
    {
        if (! $actor->hasRole(self::ROLE_SUPERADMIN)) {
            return false;
        }

        if ($target !== null && $target->is($actor)) {
            return true;
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    public static function assignableRolesFor(User $actor): array
    {
        if ($actor->hasRole(self::ROLE_SUPERADMIN)) {
            return [
                self::ROLE_SUPERADMIN => 'Superadmin',
                self::ROLE_PRECEPTOR => 'Preceptor',
                self::ROLE_DOCENTE => 'Docente',
                self::ROLE_ALUMNO => 'Alumno',
            ];
        }

        return [];
    }

    /**
     * @param  list<string>  $roles
     *
     * @throws AuthorizationException
     */
    public static function assertCanAssignRoles(User $actor, array $roles, ?User $target = null): void
    {
        if (! $actor->hasRole(self::ROLE_SUPERADMIN)) {
            throw new AuthorizationException('Solo el rol superadmin puede gestionar roles de usuarios.');
        }

        if ($target !== null && $target->is($actor) && ! in_array(self::ROLE_SUPERADMIN, $roles, true)) {
            throw new AuthorizationException('Un superadmin no puede quitarse su propio rol.');
        }

        $allowed = array_keys(self::assignableRolesFor($actor));

        foreach ($roles as $role) {
            if (! in_array($role, $allowed, true)) {
                throw new AuthorizationException("El rol [{$role}] no es asignable.");
            }
        }
    }
}
