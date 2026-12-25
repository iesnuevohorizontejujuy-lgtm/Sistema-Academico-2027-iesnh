<?php

namespace Database\Seeders;

use App\Enums\LlamadoExamen;
use App\Enums\RegimenAprobacion;
use App\Enums\RegimenMateria;
use App\Enums\Turno;
use App\Models\Alumno;
use App\Models\AlumnoCarrera;
use App\Models\AlumnoCurso;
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
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class E2ePortalSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BackendAccessSeeder::class,
            CarrerasOdijSeeder::class,
            TiposTramiteSeeder::class,
            ConfiguracionAcademicaSeeder::class,
        ]);

        $cicloActual = (int) date('Y');

        $localidad = Localidad::query()->firstOrCreate(
            ['nombre' => 'San Salvador de Jujuy'],
            [
                'departamento' => 'Dr. Manuel Belgrano',
                'provincia' => 'JUJUY',
                'codigo_postal' => '4600',
            ],
        );

        $carrera = Carrera::query()->where('odij_id', 23)->firstOrFail();
        $plan = $carrera->planesEstudio()->firstOrFail();
        $modulo1 = $plan->modulos()->where('orden', 1)->firstOrFail();

        // Docente de prueba para comisiones y tribunal
        $userDocente = User::query()->create([
            'name' => 'GOMEZ, CARLOS',
            'userName' => '30111222',
            'email' => 'docente.e2e@iesnh.edu.ar',
            'password' => 'ClaveDocente2026',
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $userDocente->assignRole(BackendRoleAssignments::ROLE_DOCENTE);

        $docente = Docente::query()->create([
            'user_id' => $userDocente->id,
            'dni' => '30111222',
            'apellido' => 'GOMEZ',
            'nombre' => 'CARLOS',
            'email' => 'docente.e2e@iesnh.edu.ar',
            'estado' => 'activo',
        ]);

        // Estudiante de prueba para E2E
        $userAlumno = User::query()->create([
            'name' => 'PEREZ, JUAN',
            'userName' => '40123456',
            'email' => 'alumno.e2e@iesnh.edu.ar',
            'password' => 'ClaveSegura2026',
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $userAlumno->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

        $alumno = Alumno::query()->create([
            'user_id' => $userAlumno->id,
            'dni' => '40123456',
            'apellido' => 'PEREZ',
            'nombre' => 'JUAN',
            'email' => 'alumno.e2e@iesnh.edu.ar',
            'telefono' => '3884000000',
            'domicilio' => 'Av. Fascio 500',
            'localidad_id' => $localidad->id,
            'estado' => 'activo',
        ]);

        $alumnoCarrera = AlumnoCarrera::query()->create([
            'alumno_id' => $alumno->id,
            'carrera_id' => $carrera->id,
            'plan_estudio_id' => $plan->id,
            'cohorte' => $cicloActual,
            'estado' => 'activo',
        ]);

        $curso = Curso::query()->create([
            'carrera_id' => $carrera->id,
            'modulo_id' => $modulo1->id,
            'ciclo_lectivo' => $cicloActual,
            'nombre' => '1° A',
            'turno' => Turno::Tarde,
            'estado' => 'activo',
        ]);

        AlumnoCurso::query()->create([
            'alumno_id' => $alumno->id,
            'alumno_carrera_id' => $alumnoCarrera->id,
            'curso_id' => $curso->id,
            'ciclo_lectivo' => $cicloActual,
            'matricula_pagada' => true,
            'practica_profesional_pagada' => true,
            'estado_odij' => 'activo',
        ]);

        PeriodoInscripcionMateria::query()->create([
            'nombre' => "Inscripción {$cicloActual}",
            'ciclo_lectivo' => $cicloActual,
            'fecha_inicio' => now()->subDays(5),
            'fecha_fin' => now()->addDays(20),
            'modo_cobro' => 'fijo_periodo',
            'monto' => 5000,
            'exime_si_matricula_externa' => true,
            'activo' => true,
        ]);

        // 1. Materia elegible para inscripción
        $matProgramacion = Materia::query()->create([
            'carrera_id' => $carrera->id,
            'modulo_id' => $modulo1->id,
            'codigo' => 'PROG-101',
            'nombre' => 'Programación Aplicada',
            'anio' => 1,
            'orden' => 1,
            'regimen' => RegimenMateria::Anual,
            'regimen_aprobacion' => RegimenAprobacion::Promocional,
            'activa' => true,
        ]);

        $claseProgramacion = Clase::query()->create([
            'curso_id' => $curso->id,
            'materia_id' => $matProgramacion->id,
            'docente_id' => $docente->id,
            'activa' => true,
        ]);

        Horario::query()->create([
            'clase_id' => $claseProgramacion->id,
            'dia_semana' => 'lunes',
            'hora_inicio' => '18:00:00',
            'hora_fin' => '20:00:00',
            'aula' => 'Lab 1',
        ]);

        // 2 y 3. Materias para mesas de examen
        $matAlgebra = Materia::query()->create([
            'carrera_id' => $carrera->id,
            'modulo_id' => $modulo1->id,
            'codigo' => 'ALG-102',
            'nombre' => 'Álgebra Aplicada',
            'anio' => 1,
            'orden' => 2,
            'regimen' => RegimenMateria::Cuatrimestral1,
            'regimen_aprobacion' => RegimenAprobacion::ExamenFinal,
            'activa' => true,
        ]);

        $claseAlgebra = Clase::query()->create([
            'curso_id' => $curso->id,
            'materia_id' => $matAlgebra->id,
            'docente_id' => $docente->id,
            'activa' => true,
        ]);

        $cursadaAlgebra = Cursada::query()->create([
            'alumno_id' => $alumno->id,
            'clase_id' => $claseAlgebra->id,
            'ciclo_lectivo' => $cicloActual,
            'modalidad' => 'regular',
            'estado' => 'regularizado',
            'tipo_inscripcion' => 'normal',
            'cerrada_at' => now()->subDays(10),
        ]);

        $matFisica = Materia::query()->create([
            'carrera_id' => $carrera->id,
            'modulo_id' => $modulo1->id,
            'codigo' => 'FIS-103',
            'nombre' => 'Física General',
            'anio' => 1,
            'orden' => 3,
            'regimen' => RegimenMateria::Cuatrimestral1,
            'regimen_aprobacion' => RegimenAprobacion::ExamenFinal,
            'activa' => true,
        ]);

        $claseFisica = Clase::query()->create([
            'curso_id' => $curso->id,
            'materia_id' => $matFisica->id,
            'docente_id' => $docente->id,
            'activa' => true,
        ]);

        $cursadaFisica = Cursada::query()->create([
            'alumno_id' => $alumno->id,
            'clase_id' => $claseFisica->id,
            'ciclo_lectivo' => $cicloActual,
            'modalidad' => 'regular',
            'estado' => 'regularizado',
            'tipo_inscripcion' => 'normal',
            'cerrada_at' => now()->subDays(10),
        ]);

        $convocatoria = ConvocatoriaExamen::query()->create([
            'nombre' => "Turno Examen {$cicloActual}",
            'fecha_inicio' => now()->subDays(2),
            'fecha_fin' => now()->addDays(20),
            'modo_cobro' => 'fijo_ficha',
            'monto' => 5000,
            'cantidad_llamados' => 2,
            'max_materias_por_ficha' => 8,
            'permite_multiples_llamados_misma_materia' => false,
            'permite_libre_sin_cursada' => false,
            'habilitado' => true,
        ]);

        MesaExamen::query()->create([
            'convocatoria_id' => $convocatoria->id,
            'materia_id' => $matAlgebra->id,
            'fecha' => now()->addDays(15)->toDateString(),
            'hora' => '18:00:00',
            'fecha_limite_inscripcion' => now()->addDays(12),
            'llamado' => LlamadoExamen::PrimerLlamado,
            'turno' => 'tarde',
            'ciclo_lectivo' => $cicloActual,
            'aula' => 'Aula 2',
            'presidente_id' => $docente->id,
            'estado' => 'abierta',
        ]);

        $mesaFisica = MesaExamen::query()->create([
            'convocatoria_id' => $convocatoria->id,
            'materia_id' => $matFisica->id,
            'fecha' => now()->addDays(16)->toDateString(),
            'hora' => '19:00:00',
            'fecha_limite_inscripcion' => now()->addDays(12),
            'llamado' => LlamadoExamen::PrimerLlamado,
            'turno' => 'tarde',
            'ciclo_lectivo' => $cicloActual,
            'aula' => 'Aula 3',
            'presidente_id' => $docente->id,
            'estado' => 'abierta',
        ]);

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
            'fecha' => $mesaFisica->fecha->toDateString(),
            'materias' => [
                [
                    'materia' => $matFisica->nombre,
                    'condicion' => 'regular',
                    'llamado' => LlamadoExamen::PrimerLlamado->value,
                    'fecha' => $mesaFisica->fecha->toDateString(),
                ],
            ],
            'monto' => 2500,
            'status' => 'approved',
            'paid_at' => now()->subDay(),
        ]);

        $inscripcionFisica = InscripcionMesa::query()->create([
            'mesa_examen_id' => $mesaFisica->id,
            'alumno_id' => $alumno->id,
            'cursada_id' => $cursadaFisica->id,
            'ficha_permiso_examen_id' => $fichaAprobada->id,
            'condicion_inscripcion' => 'regular',
            'estado' => 'inscripto',
        ]);

        FichaPermisoExamenItem::query()->create([
            'ficha_id' => $fichaAprobada->id,
            'mesa_examen_id' => $mesaFisica->id,
            'materia_id' => $matFisica->id,
            'cursada_id' => $cursadaFisica->id,
            'inscripcion_mesa_id' => $inscripcionFisica->id,
            'condicion' => 'regular',
            'llamado' => LlamadoExamen::PrimerLlamado->value,
            'fecha_examen' => $mesaFisica->fecha->toDateString(),
        ]);
    }
}
