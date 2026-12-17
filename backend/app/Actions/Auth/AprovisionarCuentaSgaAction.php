<?php

namespace App\Actions\Auth;

use App\Models\Alumno;
use App\Models\Docente;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AprovisionarCuentaSgaAction
{
    /**
     * Genera o vincula una cuenta de acceso al SGA para el alumno indicado.
     */
    public function paraAlumno(Alumno $alumno): User
    {
        return $this->aprovisionarParaPerfil(
            perfil: $alumno,
            roleName: BackendRoleAssignments::ROLE_ALUMNO,
            dominioPlaceholder: 'alumnos.iesnh.local',
        );
    }

    /**
     * Genera o vincula una cuenta de acceso al SGA para el docente indicado.
     */
    public function paraDocente(Docente $docente): User
    {
        return $this->aprovisionarParaPerfil(
            perfil: $docente,
            roleName: BackendRoleAssignments::ROLE_DOCENTE,
            dominioPlaceholder: 'docentes.iesnh.local',
        );
    }

    /**
     * Restablece la contraseña al DNI, exige cambio en el próximo ingreso y revoca tokens activos.
     */
    public function blanquearClaveAlDni(User $user, string $dni): void
    {
        $dniNormalizado = $this->normalizarDni($dni);

        DB::transaction(function () use ($user, $dniNormalizado): void {
            $user->forceFill([
                'password' => $dniNormalizado,
                'must_change_password' => true,
                'password_changed_at' => null,
            ])->save();

            $user->tokens()->delete();
        });
    }

    private function aprovisionarParaPerfil(
        Alumno|Docente $perfil,
        string $roleName,
        string $dominioPlaceholder,
    ): User {
        return DB::transaction(function () use ($perfil, $roleName, $dominioPlaceholder): User {
            $dni = $this->normalizarDni((string) $perfil->dni);

            /** @var User|null $user */
            $user = $perfil->user()->first()
                ?? User::query()->where('userName', $dni)->first();

            if ($user === null) {
                $nombreCompleto = trim("{$perfil->apellido}, {$perfil->nombre}", ', ');

                $user = User::query()->create([
                    'name' => $nombreCompleto !== '' ? $nombreCompleto : $dni,
                    'userName' => $dni,
                    'email' => $this->resolverEmailSeguro($perfil->email, $dni, $dominioPlaceholder),
                    'password' => $dni,
                    'must_change_password' => true,
                ]);
            }

            Role::findOrCreate($roleName, 'web');

            if (! $user->hasRole($roleName)) {
                $user->assignRole($roleName);
            }

            if ($perfil->user_id !== $user->id) {
                $perfil->forceFill(['user_id' => $user->id])->save();
            }

            return $user;
        });
    }

    private function normalizarDni(string $dni): string
    {
        $soloDigitos = preg_replace('/\D+/', '', $dni);

        if (is_string($soloDigitos) && $soloDigitos !== '') {
            return $soloDigitos;
        }

        return trim($dni);
    }

    private function resolverEmailSeguro(?string $email, string $dni, string $dominioPlaceholder): string
    {
        $placeholder = "{$dni}@{$dominioPlaceholder}";
        $emailNormalizado = is_string($email) ? mb_strtolower(trim($email), 'UTF-8') : '';

        if ($emailNormalizado === '' || filter_var($emailNormalizado, FILTER_VALIDATE_EMAIL) === false) {
            return $placeholder;
        }

        $enUso = User::query()
            ->whereRaw('LOWER(email) = ?', [$emailNormalizado])
            ->exists();

        return $enUso ? $placeholder : $emailNormalizado;
    }
}
