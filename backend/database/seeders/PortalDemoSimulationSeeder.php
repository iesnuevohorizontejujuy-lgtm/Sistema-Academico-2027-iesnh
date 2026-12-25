<?php

namespace Database\Seeders;

use App\Enums\EstadoDocumentoAlumno;
use App\Enums\EstadoTramiteAcademico;
use App\Enums\LlamadoExamen;
use App\Enums\TipoDocumentoAlumno;
use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
use App\Models\AlumnoDocumento;
use App\Models\Analitico;
use App\Models\Carrera;
use App\Models\Clase;
use App\Models\ConvocatoriaExamen;
use App\Models\Cursada;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\FichaPermisoExamen;
use App\Models\FichaPermisoExamenItem;
use App\Models\Horario;
use App\Models\InscripcionMesa;
use App\Models\Localidad;
use App\Models\Materia;
use App\Models\MesaExamen;
use App\Models\PeriodoInscripcionMateria;
use App\Models\TipoTramite;
use App\Models\TramiteAcademico;
use App\Models\TramiteEvento;
use App\Models\User;
use App\Services\Inscripcion\EvaluadorCorrelativasService;
use App\Support\BackendRoleAssignments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PortalDemoSimulationSeeder extends Seeder
{
    private const ALUMNO_DNI = '40123456';

    private const ALUMNO_PASSWORD = 'ClaveSegura2026';

    private const DOCENTE_1_DNI = '30111222';

    private const DOCENTE_2_DNI = '30222333';

    private const DOCENTE_PASSWORD = 'ClaveDocente2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Este seeder de simulación no se puede ejecutar en producción.');
        }

        $this->call([
            BackendAccessSeeder::class,
            TiposTramiteSeeder::class,
            ConfiguracionAcademicaSeeder::class,
        ]);

        $cicloActual = (int) date('Y');

        $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
        $plan = $carrera->planesEstudio()->where('activo', true)->first()
            ?? $carrera->planesEstudio()->firstOrFail();
        $modulo1 = $plan->modulos()->where('orden', 1)->firstOrFail();
        $modulo2 = $plan->modulos()->where('orden', 2)->firstOrFail();

        $materiasModulo1 = Materia::query()
            ->where('carrera_id', $carrera->id)
            ->where('modulo_id', $modulo1->id)
            ->where('activa', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $materiasModulo2 = Materia::query()
            ->where('carrera_id', $carrera->id)
            ->where('modulo_id', $modulo2->id)
            ->where('activa', true)
            ->with('correlativas')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        if ($materiasModulo1->count() < 7 || $materiasModulo2->isEmpty()) {
            throw new RuntimeException('Faltan materias del plan para simular la trayectoria completa. Ejecutá primero MateriasCarrerasSeeder.');
        }

        DB::transaction(function () use (
            $cicloActual,
            $carrera,
            $plan,
            $modulo1,
            $modulo2,
            $materiasModulo1,
            $materiasModulo2,
        ): void {
            $localidad = Localidad::query()->firstOrCreate(
                ['nombre' => 'San Salvador de Jujuy'],
                [
                    'departamento' => 'Dr. Manuel Belgrano',
                    'provincia' => 'JUJUY',
                    'codigo_postal' => '4600',
                ],
            );

            // Docentes de demostración
            $docente1 = $this->upsertDocente(
                dni: self::DOCENTE_1_DNI,
                apellido: 'GOMEZ',
                nombre: 'CARLOS',
                email: 'docente.demo1@iesnh.edu.ar',
            );
            $docente2 = $this->upsertDocente(
                dni: self::DOCENTE_2_DNI,
                apellido: 'ROLDAN',
                nombre: 'LAURA',
                email: 'docente.demo2@iesnh.edu.ar',
            );

            // Alumno de demostración
            $userAlumno = User::query()->updateOrCreate(
                ['userName' => self::ALUMNO_DNI],
                [
                    'name' => 'PEREZ, JUAN',
                    'email' => 'alumno.demo@iesnh.edu.ar',
                    'password' => self::ALUMNO_PASSWORD,
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                ],
            );
            $userAlumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

            $alumno = Alumno::query()->updateOrCreate(
                ['dni' => self::ALUMNO_DNI],
                [
                    'user_id' => $userAlumno->id,
                    'apellido' => 'PEREZ',
                    'nombre' => 'JUAN',
                    'email' => 'alumno.demo@iesnh.edu.ar',
                    'telefono' => '3884001234',
                    'domicilio' => 'Av. Fascio 500',
                    'localidad_id' => $localidad->id,
                    'estado' => 'activo',
                ],
            );

            $alumnoCarrera = AlumnoCarrera::query()->updateOrCreate(
                [
                    'alumno_id' => $alumno->id,
                    'carrera_id' => $carrera->id,
                ],
                [
                    'plan_estudio_id' => $plan->id,
                    'cohorte' => $cicloActual - 1,
                    'estado' => 'activo',
                ],
            );

            // Período activo de inscripción a materias
            PeriodoInscripcionMateria::query()->updateOrCreate(
                [
                    'ciclo_lectivo' => $cicloActual,
                    'nombre' => "Inscripción {$cicloActual}",
                ],
                [
                    'fecha_inicio' => now()->subDays(5),
                    'fecha_fin' => now()->addDays(25),
                    'modo_cobro' => 'fijo_periodo',
                    'monto' => 5000,
                    'exime_si_matricula_externa' => true,
                    'activo' => true,
                ],
            );

            // Cursos activos
            $curso1A = Curso::query()->updateOrCreate(
                [
                    'carrera_id' => $carrera->id,
                    'modulo_id' => $modulo1->id,
                    'ciclo_lectivo' => $cicloActual,
                    'nombre' => '1° A',
                    'turno' => Turno::Tarde,
                ],
                ['estado' => 'activo'],
            );
            $curso2A = Curso::query()->updateOrCreate(
                [
                    'carrera_id' => $carrera->id,
                    'modulo_id' => $modulo2->id,
                    'ciclo_lectivo' => $cicloActual,
                    'nombre' => '2° A',
                    'turno' => Turno::Tarde,
                ],
                ['estado' => 'activo'],
            );
            $curso2B = Curso::query()->updateOrCreate(
                [
                    'carrera_id' => $carrera->id,
                    'modulo_id' => $modulo2->id,
                    'ciclo_lectivo' => $cicloActual,
                    'nombre' => '2° B',
                    'turno' => Turno::Noche,
                ],
                ['estado' => 'activo'],
            );

            // Inscripción del alumno a 2° A con matrícula y práctica pagadas
            AlumnoCurso::query()->updateOrCreate(
                [
                    'alumno_id' => $alumno->id,
                    'curso_id' => $curso2A->id,
                ],
                [
                    'alumno_carrera_id' => $alumnoCarrera->id,
                    'ciclo_lectivo' => $cicloActual,
                    'matricula_pagada' => true,
                    'practica_profesional_pagada' => true,
                    'estado_odij' => 'activo',
                ],
            );

            // Primeras 4 materias de 1° año: aprobadas en analítico
            $notasAprobadas = [8, 9, 8, 9];
            foreach ($materiasModulo1->take(4)->values() as $idx => $materia) {
                Analitico::query()->updateOrCreate(
                    [
                        'alumno_id' => $alumno->id,
                        'materia_id' => $materia->id,
                    ],
                    [
                        'carrera_id' => $carrera->id,
                        'plan_estudio_id' => $plan->id,
                        'condicion_final' => 'Examen Final',
                        'nota_final' => $notasAprobadas[$idx] ?? 8,
                        'fecha_nota_final' => now()->subMonths(6 - $idx)->toDateString(),
                    ],
                );
            }

            // Siguientes 3 materias de 1° año: regularizadas (habilitan mesas de examen)
            $materiasRegularizadas = $materiasModulo1->slice(4, 3)->values();
            $cursadasRegularizadas = [];
            foreach ($materiasRegularizadas as $materia) {
                $clase = Clase::query()->updateOrCreate(
                    [
                        'curso_id' => $curso1A->id,
                        'materia_id' => $materia->id,
                    ],
                    [
                        'docente_id' => $docente1->id,
                        'cupo_maximo' => 35,
                        'activa' => true,
                    ],
                );

                $cursadasRegularizadas[$materia->id] = Cursada::query()->updateOrCreate(
                    [
                        'alumno_id' => $alumno->id,
                        'clase_id' => $clase->id,
                        'ciclo_lectivo' => $cicloActual,
                    ],
                    [
                        'modalidad' => 'regular',
                        'estado' => 'regularizado',
                        'tipo_inscripcion' => 'cursada',
                        'cerrada_at' => now()->subDays(10),
                    ],
                );
            }

            // Convocatoria activa ($5.000 fijo hasta 8 materias, eligiendo 1er o 2do llamado por materia)
            $convocatoria = ConvocatoriaExamen::query()->updateOrCreate(
                ['nombre' => "Turno Examen {$cicloActual}"],
                [
                    'fecha_inicio' => now()->subDays(2),
                    'fecha_fin' => now()->addDays(25),
                    'modo_cobro' => 'fijo_ficha',
                    'monto' => 5000,
                    'cantidad_llamados' => 2,
                    'max_materias_por_ficha' => 8,
                    'permite_multiples_llamados_misma_materia' => false,
                    'permite_libre_sin_cursada' => false,
                    'habilitado' => true,
                ],
            );

            $configMesas = [
                ['days' => 10, 'hora' => '18:00:00', 'aula' => 'Aula 12', 'conSegundoLlamado' => true],
                ['days' => 14, 'hora' => '19:00:00', 'aula' => 'Aula 14', 'conSegundoLlamado' => true],
                ['days' => 18, 'hora' => '18:00:00', 'aula' => 'Aula 08', 'conSegundoLlamado' => false],
            ];

            $mesasCreadas = [];
            foreach ($materiasRegularizadas as $idx => $materia) {
                $cfg = $configMesas[$idx] ?? $configMesas[0];
                $mesasCreadas[] = MesaExamen::query()->updateOrCreate(
                    [
                        'convocatoria_id' => $convocatoria->id,
                        'materia_id' => $materia->id,
                        'llamado' => LlamadoExamen::PrimerLlamado,
                        'ciclo_lectivo' => $cicloActual,
                    ],
                    [
                        'fecha' => now()->addDays($cfg['days'])->toDateString(),
                        'hora' => $cfg['hora'],
                        'fecha_limite_inscripcion' => now()->addDays(max(5, $cfg['days'] - 2)),
                        'turno' => 'tarde',
                        'aula' => $cfg['aula'],
                        'presidente_id' => $docente1->id,
                        'vocal1_id' => $docente2->id,
                        'estado' => 'abierta',
                    ],
                );

                if ($cfg['conSegundoLlamado']) {
                    MesaExamen::query()->updateOrCreate(
                        [
                            'convocatoria_id' => $convocatoria->id,
                            'materia_id' => $materia->id,
                            'llamado' => LlamadoExamen::SegundoLlamado,
                            'ciclo_lectivo' => $cicloActual,
                        ],
                        [
                            'fecha' => now()->addDays($cfg['days'] + 7)->toDateString(),
                            'hora' => $cfg['hora'],
                            'fecha_limite_inscripcion' => now()->addDays($cfg['days'] + 5),
                            'turno' => 'tarde',
                            'aula' => $cfg['aula'],
                            'presidente_id' => $docente1->id,
                            'vocal1_id' => $docente2->id,
                            'estado' => 'abierta',
                        ],
                    );
                }
            }

            // En la 3ra mesa creamos un permiso aprobado e inscripción confirmada (para ver PDF en Mis inscripciones)
            $mesaConfirmada = $mesasCreadas[2] ?? null;
            $materiaConfirmada = $materiasRegularizadas->get(2);
            if ($mesaConfirmada && $materiaConfirmada) {
                $cursadaConfirmada = $cursadasRegularizadas[$materiaConfirmada->id] ?? null;

                $inscripcionExistente = InscripcionMesa::query()
                    ->where('mesa_examen_id', $mesaConfirmada->id)
                    ->where('alumno_id', $alumno->id)
                    ->first();

                if ($inscripcionExistente === null) {
                    $fichaAprobada = FichaPermisoExamen::query()->create([
                        'public_token' => (string) Str::uuid(),
                        'alumno_id' => $alumno->id,
                        'carrera_id' => $carrera->id,
                        'plan_estudio_id' => $plan->id,
                        'convocatoria_id' => $convocatoria->id,
                        'turno' => 'tarde',
                        'llamado' => LlamadoExamen::PrimerLlamado->value,
                        'apellido' => $alumno->apellido,
                        'nombres' => $alumno->nombre,
                        'dni' => $alumno->dni,
                        'fecha' => $mesaConfirmada->fecha->toDateString(),
                        'materias' => [
                            [
                                'materia' => $materiaConfirmada->nombre,
                                'condicion' => 'regular',
                                'llamado' => LlamadoExamen::PrimerLlamado->value,
                                'fecha' => $mesaConfirmada->fecha->toDateString(),
                            ],
                        ],
                        'monto' => 2500,
                        'status' => 'approved',
                        'paid_at' => now()->subDay(),
                    ]);

                    $inscripcion = InscripcionMesa::query()->create([
                        'mesa_examen_id' => $mesaConfirmada->id,
                        'alumno_id' => $alumno->id,
                        'cursada_id' => $cursadaConfirmada?->id,
                        'ficha_permiso_examen_id' => $fichaAprobada->id,
                        'condicion_inscripcion' => 'regular',
                        'estado' => 'inscripto',
                    ]);

                    FichaPermisoExamenItem::query()->create([
                        'ficha_id' => $fichaAprobada->id,
                        'mesa_examen_id' => $mesaConfirmada->id,
                        'materia_id' => $materiaConfirmada->id,
                        'cursada_id' => $cursadaConfirmada?->id,
                        'inscripcion_mesa_id' => $inscripcion->id,
                        'condicion' => 'regular',
                        'llamado' => LlamadoExamen::PrimerLlamado->value,
                        'fecha_examen' => $mesaConfirmada->fecha->toDateString(),
                    ]);
                }
            }

            // Evaluación de correlativas para 2° año
            $evaluador = app(EvaluadorCorrelativasService::class);
            $aprobadasIds = $evaluador->materiasAprobadasIds($alumno);
            $regularesIds = $evaluador->materiasRegularesVigentesIds($alumno);

            $diasTarde = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes'];
            $franjasTarde = [
                ['14:00:00', '16:00:00', 'Aula 04'],
                ['16:15:00', '18:15:00', 'Lab 01'],
                ['14:30:00', '16:30:00', 'Aula 07'],
                ['16:45:00', '18:45:00', 'Lab 03'],
                ['15:00:00', '17:00:00', 'Aula 10'],
            ];
            $franjasNoche = [
                ['19:00:00', '21:00:00', 'Aula 05'],
                ['20:15:00', '22:15:00', 'Lab 02'],
                ['19:00:00', '21:00:00', 'Aula 09'],
                ['20:15:00', '22:15:00', 'Lab 04'],
                ['19:30:00', '21:30:00', 'Aula 11'],
            ];

            $materiasElegibles2 = $materiasModulo2
                ->filter(fn (Materia $m): bool => $evaluador->cumpleParaCursar($m, $aprobadasIds, $regularesIds))
                ->values();

            $cursadasActivasCreadas = 0;

            foreach ($materiasElegibles2 as $idx => $materia) {
                $dia1 = $diasTarde[$idx % count($diasTarde)];
                $dia2 = $diasTarde[($idx + 2) % count($diasTarde)];
                [$iniT, $finT, $aulaT] = $franjasTarde[$idx % count($franjasTarde)];
                [$iniN, $finN, $aulaN] = $franjasNoche[$idx % count($franjasNoche)];

                $clase2A = Clase::query()->updateOrCreate(
                    [
                        'curso_id' => $curso2A->id,
                        'materia_id' => $materia->id,
                    ],
                    [
                        'docente_id' => $docente1->id,
                        'cupo_maximo' => 35,
                        'activa' => true,
                    ],
                );
                Horario::query()->updateOrCreate(
                    ['clase_id' => $clase2A->id, 'dia_semana' => $dia1],
                    ['hora_inicio' => $iniT, 'hora_fin' => $finT, 'aula' => $aulaT],
                );

                $clase2B = Clase::query()->updateOrCreate(
                    [
                        'curso_id' => $curso2B->id,
                        'materia_id' => $materia->id,
                    ],
                    [
                        'docente_id' => $docente2->id,
                        'cupo_maximo' => 30,
                        'activa' => true,
                    ],
                );
                Horario::query()->updateOrCreate(
                    ['clase_id' => $clase2B->id, 'dia_semana' => $dia2],
                    ['hora_inicio' => $iniN, 'hora_fin' => $finN, 'aula' => $aulaN],
                );

                // Dejamos las primeras 2 materias elegibles en curso y el resto disponibles para inscribir desde /sga/materias
                if ($cursadasActivasCreadas < 2) {
                    Cursada::query()->updateOrCreate(
                        [
                            'alumno_id' => $alumno->id,
                            'clase_id' => $clase2A->id,
                            'ciclo_lectivo' => $cicloActual,
                        ],
                        [
                            'modalidad' => 'regular',
                            'estado' => 'cursando',
                            'tipo_inscripcion' => 'cursada',
                        ],
                    );
                    $cursadasActivasCreadas++;
                }
            }

            // Legajo documental (todos los tipos)
            $estadosDocs = [
                TipoDocumentoAlumno::DniFrente->value => [EstadoDocumentoAlumno::Verificado, true],
                TipoDocumentoAlumno::DniDorso->value => [EstadoDocumentoAlumno::Verificado, true],
                TipoDocumentoAlumno::FotoCarnet->value => [EstadoDocumentoAlumno::Verificado, true],
                TipoDocumentoAlumno::PartidaNacimiento->value => [EstadoDocumentoAlumno::PresentadoDigital, false],
                TipoDocumentoAlumno::TituloSecundario->value => [EstadoDocumentoAlumno::Pendiente, false],
            ];

            foreach ($estadosDocs as $tipo => [$estado, $fisico]) {
                AlumnoDocumento::query()->updateOrCreate(
                    [
                        'alumno_id' => $alumno->id,
                        'tipo_documento' => $tipo,
                    ],
                    [
                        'estado' => $estado,
                        'presentado_fisico' => $fisico,
                        'verificado_at' => $estado === EstadoDocumentoAlumno::Verificado ? now()->subDays(15) : null,
                    ],
                );
            }

            // Trámites académicos de demostración
            $tipoCertRegular = TipoTramite::query()->where('codigo', 'certificado_regular')->first();
            $tipoBegu = TipoTramite::query()->where('codigo', 'begu')->first();

            if ($tipoCertRegular) {
                $tramiteAprobado = TramiteAcademico::query()->updateOrCreate(
                    [
                        'codigo_seguimiento' => "DEMO-CR-{$cicloActual}",
                    ],
                    [
                        'public_token' => (string) Str::uuid(),
                        'alumno_id' => $alumno->id,
                        'carrera_id' => $carrera->id,
                        'plan_estudio_id' => $plan->id,
                        'tipo_tramite_id' => $tipoCertRegular->id,
                        'estado' => EstadoTramiteAcademico::Aprobado,
                        'datos_solicitud' => ['destinatario' => 'ANSES'],
                        'monto' => 0,
                        'resuelto_at' => now()->subDays(2),
                    ],
                );

                if ($tramiteAprobado->eventos()->count() === 0) {
                    TramiteEvento::query()->create([
                        'tramite_id' => $tramiteAprobado->id,
                        'estado_anterior' => null,
                        'estado_nuevo' => EstadoTramiteAcademico::Solicitado,
                        'comentario' => 'Solicitud registrada desde el portal.',
                        'actor_id' => $userAlumno->id,
                        'created_at' => now()->subDays(4),
                    ]);
                    TramiteEvento::query()->create([
                        'tramite_id' => $tramiteAprobado->id,
                        'estado_anterior' => EstadoTramiteAcademico::Solicitado,
                        'estado_nuevo' => EstadoTramiteAcademico::Aprobado,
                        'comentario' => 'Constancia aprobada por Preceptoría.',
                        'created_at' => now()->subDays(2),
                    ]);
                }
            }

            if ($tipoBegu) {
                $tramiteBegu = TramiteAcademico::query()->updateOrCreate(
                    [
                        'codigo_seguimiento' => "DEMO-BEGU-{$cicloActual}",
                    ],
                    [
                        'public_token' => (string) Str::uuid(),
                        'alumno_id' => $alumno->id,
                        'carrera_id' => $carrera->id,
                        'plan_estudio_id' => $plan->id,
                        'tipo_tramite_id' => $tipoBegu->id,
                        'estado' => EstadoTramiteAcademico::EnRevision,
                        'datos_solicitud' => [
                            'domicilio' => 'Av. Fascio 500',
                            'localidad' => 'San Salvador de Jujuy',
                            'linea_transporte' => 'Santa Ana Línea 7',
                            'tramo' => 'Centro - Alto Comedero',
                        ],
                        'monto' => 0,
                    ],
                );

                if ($tramiteBegu->eventos()->count() === 0) {
                    TramiteEvento::query()->create([
                        'tramite_id' => $tramiteBegu->id,
                        'estado_anterior' => null,
                        'estado_nuevo' => EstadoTramiteAcademico::Solicitado,
                        'comentario' => 'Beneficio BEGU solicitado.',
                        'actor_id' => $userAlumno->id,
                        'created_at' => now()->subDay(),
                    ]);
                    TramiteEvento::query()->create([
                        'tramite_id' => $tramiteBegu->id,
                        'estado_anterior' => EstadoTramiteAcademico::Solicitado,
                        'estado_nuevo' => EstadoTramiteAcademico::EnRevision,
                        'comentario' => 'En verificación de documentación por Alumnado.',
                        'created_at' => now()->subHours(6),
                    ]);
                }
            }
        });

        $this->command?->info('PortalDemoSimulationSeeder ejecutado correctamente.');
        $this->command?->info('Alumno Demo -> DNI/Usuario: '.self::ALUMNO_DNI.' | Clave: '.self::ALUMNO_PASSWORD);
        $this->command?->info('Docente 1   -> DNI/Usuario: '.self::DOCENTE_1_DNI.' | Clave: '.self::DOCENTE_PASSWORD);
        $this->command?->info('Docente 2   -> DNI/Usuario: '.self::DOCENTE_2_DNI.' | Clave: '.self::DOCENTE_PASSWORD);
    }

    private function upsertDocente(string $dni, string $apellido, string $nombre, string $email): Docente
    {
        $user = User::query()->updateOrCreate(
            ['userName' => $dni],
            [
                'name' => "{$apellido}, {$nombre}",
                'email' => $email,
                'password' => self::DOCENTE_PASSWORD,
                'must_change_password' => false,
                'password_changed_at' => now(),
            ],
        );
        $user->assignRole(BackendRoleAssignments::ROLE_DOCENTE);

        return Docente::query()->updateOrCreate(
            ['dni' => $dni],
            [
                'user_id' => $user->id,
                'apellido' => $apellido,
                'nombre' => $nombre,
                'email' => $email,
                'estado' => 'activo',
            ],
        );
    }
}
