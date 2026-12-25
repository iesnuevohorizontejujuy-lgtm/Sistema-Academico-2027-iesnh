<?php

namespace App\Actions\Integraciones;

use App\Actions\Academico\GenerarComisionesCursoAction;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\AuditLog;
use App\Models\Curso;
use App\Models\Modulo;
use App\Models\PlanEstudio;
use App\Models\User;
use App\Services\External\OdijEquivalenciaResolver;
use App\Support\AsocodijNombreNormalizer;
use App\Support\BackendRoleAssignments;
use Illuminate\Support\Facades\DB;

class SincronizarAlumnoExternoAction
{
    public function __construct(
        private readonly OdijEquivalenciaResolver $resolver,
        private readonly GenerarComisionesCursoAction $generarComisionesCursoAction = new GenerarComisionesCursoAction,
    ) {}

    /**
     * @param  array<string, mixed>  $payloadAlumno
     * @param  array{periodo_desde?: int|string|null, periodo_hasta?: int|string|null, carrera?: string|null, turno?: string|null, solo_inscripciones_fecha?: string|null}  $filtros
     * @return array{
     *     status: string,
     *     dni: string,
     *     alumno_id: int|null,
     *     user_created: bool,
     *     inscripciones_procesadas: int,
     *     inscripciones_omitidas: int,
     *     cursos_creados: int,
     *     periodos_encontrados: list<int>,
     *     advertencias: list<string>
     * }
     */
    public function handle(array $payloadAlumno, array $filtros = [], bool $dryRun = false): array
    {
        $dni = AsocodijNombreNormalizer::dni(isset($payloadAlumno['dni']) ? (string) $payloadAlumno['dni'] : null);
        $advertencias = [];

        if ($dni === '') {
            return [
                'status' => 'omitido',
                'dni' => '',
                'alumno_id' => null,
                'user_created' => false,
                'inscripciones_procesadas' => 0,
                'inscripciones_omitidas' => 0,
                'cursos_creados' => 0,
                'periodos_encontrados' => [],
                'advertencias' => ['Registro omitido: DNI vacío o inválido.'],
            ];
        }

        $inscripcionesRaw = array_values(array_filter(
            (array) ($payloadAlumno['inscripciones'] ?? []),
            'is_array',
        ));

        usort($inscripcionesRaw, static function (array $a, array $b): int {
            $periodoCmp = ((int) ($a['periodo'] ?? 0)) <=> ((int) ($b['periodo'] ?? 0));

            if ($periodoCmp !== 0) {
                return $periodoCmp;
            }

            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        $inscripcionesFiltradas = $this->filtrarInscripciones($inscripcionesRaw, $filtros);
        $periodosEncontrados = collect($inscripcionesFiltradas)
            ->pluck('periodo')
            ->filter(fn (mixed $periodo): bool => is_numeric($periodo) && (int) $periodo > 0)
            ->map(fn (mixed $periodo): int => (int) $periodo)
            ->unique()
            ->values()
            ->all();

        if ($inscripcionesFiltradas === []) {
            return [
                'status' => 'omitido',
                'dni' => $dni,
                'alumno_id' => null,
                'user_created' => false,
                'inscripciones_procesadas' => 0,
                'inscripciones_omitidas' => count($inscripcionesRaw),
                'cursos_creados' => 0,
                'periodos_encontrados' => $periodosEncontrados,
                'advertencias' => ['Sin inscripciones que coincidan con los filtros aplicados.'],
            ];
        }

        $inscripcionesResueltas = [];
        $inscripcionesOmitidas = 0;

        foreach ($inscripcionesFiltradas as $insc) {
            $periodo = (int) ($insc['periodo'] ?? 0);
            $carreraExterna = trim((string) ($insc['carrera'] ?? ''));
            $cursoExterno = trim((string) ($insc['curso'] ?? ''));
            $odijCarreraId = isset($insc['carrera_id']) && is_numeric($insc['carrera_id'])
                ? (int) $insc['carrera_id']
                : null;

            if ($periodo <= 0 || $carreraExterna === '' || $cursoExterno === '') {
                $inscripcionesOmitidas++;
                $advertencias[] = "DNI {$dni}: inscripción sin período, carrera o curso válidos.";

                continue;
            }

            $resuelto = $this->resolver->resolverCarreraYPlan($carreraExterna, $periodo, $odijCarreraId);

            if ($resuelto === null) {
                $inscripcionesOmitidas++;
                $advertencias[] = "DNI {$dni}: no se pudo resolver carrera/plan para [{$carreraExterna}] en período {$periodo}.";

                continue;
            }

            $inscripcionesResueltas[] = [
                'insc' => $insc,
                'periodo' => $periodo,
                'resuelto' => $resuelto,
            ];
        }

        if ($inscripcionesResueltas === []) {
            return [
                'status' => 'omitido',
                'dni' => $dni,
                'alumno_id' => null,
                'user_created' => false,
                'inscripciones_procesadas' => 0,
                'inscripciones_omitidas' => $inscripcionesOmitidas,
                'cursos_creados' => 0,
                'periodos_encontrados' => $periodosEncontrados,
                'advertencias' => $advertencias,
            ];
        }

        if ($dryRun) {
            $procesadasDry = 0;

            foreach ($inscripcionesResueltas as $item) {
                $modulo = $this->resolver->resolverModulo(
                    $item['resuelto']['plan'],
                    (string) ($item['insc']['curso'] ?? ''),
                    $item['resuelto']['equivalencia'],
                );

                if ($modulo === null) {
                    $inscripcionesOmitidas++;
                    $advertencias[] = "DNI {$dni}: sin módulo equivalente para [{$item['insc']['curso']}] en plan [{$item['resuelto']['plan']->nombre}].";

                    continue;
                }

                $procesadasDry++;
            }

            $existe = Alumno::query()->where('dni', $dni)->exists();

            return [
                'status' => $procesadasDry > 0 ? ($existe ? 'actualizado' : 'creado') : 'omitido',
                'dni' => $dni,
                'alumno_id' => null,
                'user_created' => ! $existe && $procesadasDry > 0,
                'inscripciones_procesadas' => $procesadasDry,
                'inscripciones_omitidas' => $inscripcionesOmitidas,
                'cursos_creados' => 0,
                'periodos_encontrados' => $periodosEncontrados,
                'advertencias' => $advertencias,
            ];
        }

        return DB::transaction(function () use (
            $payloadAlumno,
            $dni,
            $inscripcionesResueltas,
            $periodosEncontrados,
            &$inscripcionesOmitidas,
            &$advertencias,
        ): array {
            $nombre = AsocodijNombreNormalizer::nombreCompleto((string) ($payloadAlumno['nombre_completo'] ?? ''));

            /** @var Alumno|null $alumno */
            $alumno = Alumno::query()
                ->with('user')
                ->where('dni', $dni)
                ->lockForUpdate()
                ->first();

            $esNuevo = $alumno === null;
            $userCreated = false;

            $emailEntrante = isset($payloadAlumno['email']) && is_string($payloadAlumno['email'])
                ? mb_strtolower(trim($payloadAlumno['email']), 'UTF-8')
                : null;

            if ($emailEntrante === '') {
                $emailEntrante = null;
            }

            $user = $alumno?->user ?? User::query()->where('userName', $dni)->first();

            [$emailAlumnoFinal, $emailUserFinal, $emailAdvertencia] = $this->resolverEmailsNoDestructivos(
                dni: $dni,
                emailEntrante: $emailEntrante,
                alumnoActual: $alumno,
                userActual: $user,
            );

            if ($emailAdvertencia !== null) {
                $advertencias[] = $emailAdvertencia;
            }

            if ($user === null) {
                $user = User::query()->create([
                    'name' => trim("{$nombre['apellido']}, {$nombre['nombre']}", ', '),
                    'userName' => $dni,
                    'email' => $emailUserFinal,
                    'password' => $dni,
                    'must_change_password' => true,
                ]);
                $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
                $userCreated = true;
            } elseif ($this->esEmailReemplazable($user->email) && $emailUserFinal !== $user->email) {
                $user->forceFill(['email' => $emailUserFinal])->save();
            }

            $odijId = isset($payloadAlumno['id']) && is_numeric($payloadAlumno['id'])
                ? (int) $payloadAlumno['id']
                : null;

            $datosPersonales = [];

            foreach (['cuil' => 20, 'telefono' => 60] as $campo => $longitud) {
                $valor = $payloadAlumno[$campo] ?? null;

                if ((is_string($valor) || is_numeric($valor)) && trim((string) $valor) !== '' && mb_strlen(trim((string) $valor)) <= $longitud) {
                    $datosPersonales[$campo] = trim((string) $valor);
                }
            }

            $fechaNacimiento = $payloadAlumno['fecha_nacimiento'] ?? null;

            if (is_string($fechaNacimiento)) {
                $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNacimiento);

                if ($fecha !== false && $fecha->format('Y-m-d') === $fechaNacimiento) {
                    $datosPersonales['fecha_nacimiento'] = $fechaNacimiento;
                }
            }

            if ($alumno === null) {
                $alumno = Alumno::query()->create([
                    'user_id' => $user->id,
                    'odij_id' => $odijId,
                    'dni' => $dni,
                    'apellido' => $nombre['apellido'],
                    'nombre' => $nombre['nombre'],
                    'email' => $emailAlumnoFinal,
                    'estado' => 'activo',
                    ...$datosPersonales,
                ]);
            } else {
                $updates = [];

                foreach ($datosPersonales as $campo => $valor) {
                    if (blank($alumno->{$campo})) {
                        $updates[$campo] = $valor;
                    }
                }

                if ($alumno->user_id === null) {
                    $updates['user_id'] = $user->id;
                }

                if ($alumno->odij_id === null && $odijId !== null) {
                    $updates['odij_id'] = $odijId;
                }

                if (trim((string) $alumno->apellido) === '' && $nombre['apellido'] !== '') {
                    $updates['apellido'] = $nombre['apellido'];
                }

                if (trim((string) $alumno->nombre) === '' && $nombre['nombre'] !== '') {
                    $updates['nombre'] = $nombre['nombre'];
                }

                if ($this->esEmailReemplazable($alumno->email) && $emailAlumnoFinal !== null) {
                    $updates['email'] = $emailAlumnoFinal;
                }

                if (! in_array($alumno->estado, ['egresado', 'baja'], true) && blank($alumno->estado)) {
                    $updates['estado'] = 'activo';
                }

                if ($updates !== []) {
                    $alumno->update($updates);
                }
            }

            $procesadas = 0;
            $cursosCreados = 0;

            foreach ($inscripcionesResueltas as $item) {
                $insc = $item['insc'];
                $periodo = $item['periodo'];
                $resuelto = $item['resuelto'];
                $carrera = $resuelto['carrera'];

                /** @var AlumnoCarrera|null $alumnoCarrera */
                $alumnoCarrera = AlumnoCarrera::query()
                    ->with('planEstudio.modulos')
                    ->where('alumno_id', $alumno->id)
                    ->where('carrera_id', $carrera->id)
                    ->first();

                if ($alumnoCarrera === null) {
                    $alumnoCarrera = AlumnoCarrera::query()->create([
                        'alumno_id' => $alumno->id,
                        'carrera_id' => $carrera->id,
                        'plan_estudio_id' => $resuelto['plan']->id,
                        'cohorte' => $periodo,
                        'estado' => 'activo',
                        'origen_alta' => 'api_odij',
                    ]);
                    $planParaModulo = $resuelto['plan'];
                } else {
                    $acUpdates = [];

                    if ($periodo < $alumnoCarrera->cohorte) {
                        $acUpdates['cohorte'] = $periodo;
                    }

                    if ($alumnoCarrera->plan_estudio_id === null) {
                        $acUpdates['plan_estudio_id'] = $resuelto['plan']->id;
                        $planParaModulo = $resuelto['plan'];
                    } else {
                        /** @var PlanEstudio $planParaModulo */
                        $planParaModulo = $alumnoCarrera->planEstudio;
                    }

                    if ($acUpdates !== []) {
                        $alumnoCarrera->update($acUpdates);
                    }
                }

                /** @var Modulo|null $modulo */
                $modulo = $this->resolver->resolverModulo(
                    $planParaModulo,
                    (string) ($insc['curso'] ?? ''),
                    $resuelto['equivalencia'],
                );

                if ($modulo === null) {
                    $inscripcionesOmitidas++;
                    $advertencias[] = "DNI {$dni}: sin módulo para [{$insc['curso']}] en plan [{$planParaModulo->nombre}].";

                    continue;
                }

                $division = AsocodijNombreNormalizer::division(isset($insc['division']) ? (string) $insc['division'] : null);
                $turno = AsocodijNombreNormalizer::turno(isset($insc['turno']) ? (string) $insc['turno'] : null);
                $estadoCurso = $periodo >= (int) now()->year ? 'activo' : 'finalizado';

                $curso = Curso::query()->firstOrCreate(
                    [
                        'carrera_id' => $carrera->id,
                        'modulo_id' => $modulo->id,
                        'ciclo_lectivo' => $periodo,
                        'nombre' => $division,
                        'turno' => $turno->value,
                    ],
                    [
                        'estado' => $estadoCurso,
                    ],
                );

                if ($curso->wasRecentlyCreated) {
                    $cursosCreados++;
                    $this->generarComisionesCursoAction->handle($curso);
                }

                $odijInscripcionId = isset($insc['id']) && is_numeric($insc['id'])
                    ? (int) $insc['id']
                    : null;

                $alumnoCurso = null;

                if ($odijInscripcionId !== null) {
                    $alumnoCurso = AlumnoCurso::query()
                        ->where('odij_inscripcion_id', $odijInscripcionId)
                        ->lockForUpdate()
                        ->first();
                }

                if ($alumnoCurso === null) {
                    $alumnoCurso = AlumnoCurso::query()
                        ->where('alumno_id', $alumno->id)
                        ->where('curso_id', $curso->id)
                        ->lockForUpdate()
                        ->first();
                }

                if ($alumnoCurso !== null && $alumnoCurso->alumno_id !== $alumno->id) {
                    $inscripcionesOmitidas++;
                    $advertencias[] = "DNI {$dni}: la inscripción ODIJ está vinculada a otro alumno y requiere revisión.";

                    continue;
                }

                if ($alumnoCurso === null && $odijInscripcionId === null) {
                    $hayCorreccion = AlumnoCurso::query()
                        ->where('alumno_id', $alumno->id)
                        ->where('alumno_carrera_id', $alumnoCarrera->id)
                        ->where('ciclo_lectivo', $periodo)
                        ->whereHas('curso', fn ($query) => $query->where('modulo_id', $modulo->id))
                        ->whereExists(fn ($query) => $query->selectRaw('1')
                            ->from('audit_logs')
                            ->whereColumn('audit_logs.entidad_id', 'alumno_curso.id')
                            ->where('audit_logs.entidad_tipo', AlumnoCurso::class)
                            ->where('audit_logs.accion', 'cambio_curso_alumno'))
                        ->exists();

                    if ($hayCorreccion) {
                        $inscripcionesOmitidas++;
                        $advertencias[] = "DNI {$dni}: ODIJ no informó el ID de inscripción y existe un curso corregido; requiere revisión para evitar duplicados.";

                        continue;
                    }
                }

                $datosCurso = [
                    'alumno_id' => $alumno->id,
                    'alumno_carrera_id' => $alumnoCarrera->id,
                    'curso_id' => $curso->id,
                    'ciclo_lectivo' => $periodo,
                    'odij_inscripcion_id' => $odijInscripcionId,
                    'nro_ficha' => isset($insc['nro_ficha']) && is_numeric($insc['nro_ficha']) ? (int) $insc['nro_ficha'] : null,
                    'fecha_inscripcion' => isset($insc['fecha']) && is_string($insc['fecha']) && $insc['fecha'] !== '' ? $insc['fecha'] : null,
                    'estado_odij' => isset($insc['estado']) && is_string($insc['estado']) && $insc['estado'] !== '' ? $insc['estado'] : 'activo',
                    'matricula_pagada' => (bool) ($insc['matricula'] ?? false),
                    'practica_profesional_pagada' => (bool) ($insc['practica_profesional'] ?? false),
                    'cuotas_odij' => is_array($insc['cuotas'] ?? null) ? $insc['cuotas'] : null,
                    'origen' => 'api_odij',
                ];

                if ($alumnoCurso === null) {
                    AlumnoCurso::query()->create($datosCurso);
                } else {
                    if ($odijInscripcionId === null) {
                        unset($datosCurso['odij_inscripcion_id']);
                    }

                    $cursoCorregido = AuditLog::query()
                        ->where('entidad_tipo', AlumnoCurso::class)
                        ->where('entidad_id', $alumnoCurso->id)
                        ->where('accion', 'cambio_curso_alumno')
                        ->exists();

                    if ($cursoCorregido) {
                        if ($alumnoCurso->ciclo_lectivo !== $periodo || $alumnoCurso->alumno_carrera_id !== $alumnoCarrera->id) {
                            $inscripcionesOmitidas++;
                            $advertencias[] = "DNI {$dni}: la inscripción corregida difiere en carrera o ciclo de ODIJ y requiere revisión.";

                            continue;
                        }

                        if ($alumnoCurso->curso_id !== $curso->id) {
                            $advertencias[] = "DNI {$dni}: se conservó el curso corregido en el SGA; ODIJ informa otro curso.";
                        }

                        unset($datosCurso['curso_id'], $datosCurso['alumno_id'], $datosCurso['alumno_carrera_id'], $datosCurso['ciclo_lectivo']);
                    }

                    if (! isset($insc['matricula'])) {
                        unset($datosCurso['matricula_pagada']);
                    }

                    if (! isset($insc['practica_profesional'])) {
                        unset($datosCurso['practica_profesional_pagada']);
                    }

                    if (! is_array($insc['cuotas'] ?? null)) {
                        unset($datosCurso['cuotas_odij']);
                    }

                    $alumnoCurso->update($datosCurso);
                }

                $procesadas++;
            }

            return [
                'status' => $esNuevo ? 'creado' : 'actualizado',
                'dni' => $dni,
                'alumno_id' => $alumno->id,
                'user_created' => $userCreated,
                'inscripciones_procesadas' => $procesadas,
                'inscripciones_omitidas' => $inscripcionesOmitidas,
                'cursos_creados' => $cursosCreados,
                'periodos_encontrados' => $periodosEncontrados,
                'advertencias' => $advertencias,
            ];
        });
    }

    /**
     * @param  list<array<string, mixed>>  $inscripciones
     * @param  array{periodo_desde?: int|string|null, periodo_hasta?: int|string|null, carrera?: string|null, turno?: string|null, solo_inscripciones_fecha?: string|null}  $filtros
     * @return list<array<string, mixed>>
     */
    private function filtrarInscripciones(array $inscripciones, array $filtros): array
    {
        $periodoDesde = isset($filtros['periodo_desde']) && is_numeric($filtros['periodo_desde'])
            ? (int) $filtros['periodo_desde']
            : null;
        $periodoHasta = isset($filtros['periodo_hasta']) && is_numeric($filtros['periodo_hasta'])
            ? (int) $filtros['periodo_hasta']
            : null;
        $carreraFiltro = isset($filtros['carrera']) && trim((string) $filtros['carrera']) !== ''
            ? AsocodijNombreNormalizer::carrera((string) $filtros['carrera'])
            : null;
        $turnoFiltro = isset($filtros['turno']) && trim((string) $filtros['turno']) !== ''
            ? AsocodijNombreNormalizer::turno((string) $filtros['turno'])->value
            : null;
        $fechaFiltro = $filtros['solo_inscripciones_fecha'] ?? null;

        return array_values(array_filter(
            $inscripciones,
            static function (array $insc) use ($periodoDesde, $periodoHasta, $carreraFiltro, $turnoFiltro, $fechaFiltro): bool {
                $periodo = (int) ($insc['periodo'] ?? 0);

                if ($fechaFiltro !== null && (! is_string($insc['fecha'] ?? null) || substr($insc['fecha'], 0, 10) !== $fechaFiltro)) {
                    return false;
                }

                if ($periodoDesde !== null && $periodo < $periodoDesde) {
                    return false;
                }

                if ($periodoHasta !== null && $periodo > $periodoHasta) {
                    return false;
                }

                if ($carreraFiltro !== null) {
                    $carreraInsc = AsocodijNombreNormalizer::carrera((string) ($insc['carrera'] ?? ''));

                    if ($carreraInsc !== $carreraFiltro && ! str_contains($carreraInsc, $carreraFiltro)) {
                        return false;
                    }
                }

                if ($turnoFiltro !== null) {
                    $turnoInsc = AsocodijNombreNormalizer::turno(isset($insc['turno']) ? (string) $insc['turno'] : null)->value;

                    if ($turnoInsc !== $turnoFiltro) {
                        return false;
                    }
                }

                return true;
            },
        ));
    }

    /**
     * @return array{0: string|null, 1: string, 2: string|null}
     */
    private function resolverEmailsNoDestructivos(
        string $dni,
        ?string $emailEntrante,
        ?Alumno $alumnoActual,
        ?User $userActual,
    ): array {
        $placeholder = "{$dni}@alumnos.iesnh.local";
        $advertencia = null;

        $emailAlumnoExistente = $alumnoActual?->email;
        $emailUserExistente = $userActual?->email;

        if (! $this->esEmailReemplazable($emailAlumnoExistente)) {
            $emailUser = ! $this->esEmailReemplazable($emailUserExistente)
                ? (string) $emailUserExistente
                : (string) $emailAlumnoExistente;

            return [$emailAlumnoExistente, $emailUser, null];
        }

        if ($emailEntrante === null) {
            $emailUser = ! $this->esEmailReemplazable($emailUserExistente)
                ? (string) $emailUserExistente
                : $placeholder;

            return [$emailAlumnoExistente, $emailUser, null];
        }

        $colisionAlumno = Alumno::query()
            ->where('email', $emailEntrante)
            ->when($alumnoActual !== null, fn ($query) => $query->whereKeyNot($alumnoActual->id))
            ->exists();

        $colisionUser = User::query()
            ->where('email', $emailEntrante)
            ->when($userActual !== null, fn ($query) => $query->whereKeyNot($userActual->id))
            ->exists();

        if ($colisionAlumno || $colisionUser) {
            $advertencia = "DNI {$dni}: email [{$emailEntrante}] ya pertenece a otro usuario; se mantiene placeholder.";
            $emailUser = ! $this->esEmailReemplazable($emailUserExistente)
                ? (string) $emailUserExistente
                : $placeholder;

            return [$emailAlumnoExistente, $emailUser, $advertencia];
        }

        return [$emailEntrante, $emailEntrante, null];
    }

    private function esEmailReemplazable(?string $email): bool
    {
        if ($email === null || trim($email) === '') {
            return true;
        }

        return str_ends_with(mb_strtolower(trim($email), 'UTF-8'), '@alumnos.iesnh.local');
    }
}
