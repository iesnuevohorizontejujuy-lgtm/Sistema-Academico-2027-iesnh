<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Alumno\UpdatePerfilAlumnoRequest;
use App\Models\Alumno;
use App\Models\User;
use App\Services\Alumno\AgendaAlumnoService;
use App\Services\Perfil\PerfilCooldownService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AlumnoPerfilController extends Controller
{
    /**
     * @var list<string>
     */
    private const CAMPOS_DATOS_PERSONALES = [
        'nombre',
        'apellido',
        'email',
        'cuil',
        'telefono',
        'telefono_alternativo',
        'fecha_nacimiento',
        'sexo',
        'estado_civil',
        'nacionalidad',
        'anio_egreso',
        'domicilio',
        'domicilio_detalle',
        'localidad_id',
    ];

    public function __construct(
        private readonly PerfilCooldownService $cooldownService,
        private readonly AgendaAlumnoService $agendaService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno()->firstOrFail();

        return response()->json([
            'data' => $this->serializar($alumno),
        ]);
    }

    public function update(UpdatePerfilAlumnoRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var Alumno $alumno */
        $alumno = $user->alumno()->firstOrFail();
        $validated = $request->validated();
        $camposPersonales = Arr::except($validated, ['foto_perfil']);

        $huboCambiosPersonales = $this->cooldownService->tieneCambiosEnCampos(
            model: $alumno,
            input: $camposPersonales,
            campos: self::CAMPOS_DATOS_PERSONALES,
        );

        if ($huboCambiosPersonales) {
            $this->cooldownService->assertPuedeEditar($alumno->datos_personales_actualizados_at);
        }

        DB::transaction(function () use ($alumno, $user, $camposPersonales, $huboCambiosPersonales, $request): void {
            if ($request->hasFile('foto_perfil')) {
                $this->cooldownService->actualizarFotoPerfil($user, $request->file('foto_perfil'));
            }

            if ($huboCambiosPersonales) {
                $alumno->update([
                    ...$camposPersonales,
                    'datos_personales_actualizados_at' => now(),
                ]);

                $userUpdates = [];

                if (array_key_exists('email', $camposPersonales) && $camposPersonales['email'] !== null) {
                    $userUpdates['email'] = $camposPersonales['email'];
                }

                if (array_key_exists('nombre', $camposPersonales) || array_key_exists('apellido', $camposPersonales)) {
                    $userUpdates['name'] = "{$alumno->apellido}, {$alumno->nombre}";
                }

                if ($userUpdates !== []) {
                    $user->update($userUpdates);
                }
            }
        });

        return response()->json([
            'data' => $this->serializar($alumno->fresh() ?? $alumno),
        ]);
    }

    public function agenda(Request $request): JsonResponse
    {
        /** @var Alumno $alumno */
        $alumno = $request->user()->alumno;

        return response()->json(
            $this->agendaService->obtenerParaAlumno($alumno),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(Alumno $alumno): array
    {
        $alumno->loadMissing([
            'user',
            'localidad',
            'alumnoCarreras.carrera',
            'alumnoCarreras.planEstudio',
            'documentos',
        ]);

        $cooldown = $this->cooldownService->estado($alumno->datos_personales_actualizados_at);

        return [
            'id' => $alumno->id,
            'userName' => $alumno->user?->userName,
            'dni' => $alumno->dni,
            'cuil' => $alumno->cuil,
            'apellido' => $alumno->apellido,
            'nombre' => $alumno->nombre,
            'email' => $alumno->email,
            'foto_perfil' => $this->cooldownService->urlFotoPerfil($alumno->user),
            'telefono' => $alumno->telefono,
            'telefono_alternativo' => $alumno->telefono_alternativo,
            'fecha_nacimiento' => $alumno->fecha_nacimiento?->toDateString(),
            'sexo' => $alumno->sexo,
            'estado_civil' => $alumno->estado_civil,
            'nacionalidad' => $alumno->nacionalidad,
            'anio_egreso' => $alumno->anio_egreso,
            'domicilio' => $alumno->domicilio,
            'domicilio_detalle' => $alumno->domicilio_detalle,
            'localidad_id' => $alumno->localidad_id,
            'localidad' => $alumno->localidad ? [
                'id' => $alumno->localidad->id,
                'nombre' => $alumno->localidad->nombre,
                'departamento' => $alumno->localidad->departamento,
                'provincia' => $alumno->localidad->provincia,
            ] : null,
            'estado' => $alumno->estado,
            'legajo_completo' => $alumno->legajoCompleto(),
            'datos_personales_actualizados_at' => $alumno->datos_personales_actualizados_at?->toIso8601String(),
            'puede_editar_datos_personales' => $cooldown['puede_editar_datos_personales'],
            'proxima_edicion_datos_personales' => $cooldown['proxima_edicion_datos_personales'],
            'carreras' => $alumno->alumnoCarreras->map(fn ($ac): array => [
                'carrera_id' => $ac->carrera_id,
                'carrera_nombre' => $ac->carrera?->nombre,
                'plan_estudio_id' => $ac->plan_estudio_id,
                'plan_nombre' => $ac->planEstudio?->nombre,
                'cohorte' => $ac->cohorte,
                'estado' => $ac->estado,
            ])->values()->all(),
        ];
    }
}
